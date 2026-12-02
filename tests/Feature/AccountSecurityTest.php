<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_professional_can_enroll_but_cannot_use_protected_routes_before_confirming_mfa(): void
    {
        $account = User::factory()->professional()->create();
        $account->professionalProfile()->create([
            'specialty' => 'Educación', 'license_number' => 'MFA-FICTICIO', 'years_experience' => 1,
        ]);
        $setup = route('account.two-factor');
        $this->post(route('login.store'), ['email' => $account->email, 'password' => 'password'])->assertRedirect();
        $this->get(route('professional.dashboard'))->assertRedirect($setup);
        $this->getJson(route('professional.questionnaires.index'))->assertForbidden();
        $this->get($setup)->assertRedirect(route('password.confirm'));
        $this->post(route('password.confirm.store'), ['password' => 'password'])->assertRedirect($setup);
        $this->get($setup)->assertOk();
        $this->getJson(route('two-factor.recovery-codes'))->assertForbidden();
        $this->from($setup)->post(route('two-factor.enable'))->assertRedirect($setup);
        $secret = Fortify::currentEncrypter()->decrypt($account->fresh()->two_factor_secret);
        $this->postJson(route('two-factor.confirm'), ['code' => (new Google2FA)->getCurrentOtp($secret)])->assertOk();
        $this->get($setup)->assertOk()->assertSessionHas('auth.mfa_proof');
        $this->get(route('professional.dashboard'))->assertOk();
        $this->deleteJson(route('two-factor.disable'))->assertForbidden();
        $this->assertTrue($account->fresh()->hasEnabledTwoFactorAuthentication());
    }

    public function test_old_privileged_sessions_cannot_read_mfa_codes_or_use_direct_routes(): void
    {
        foreach (['professional', 'admin'] as $role) {
            $account = User::factory()->create(['role' => $role]);
            $account->forceFill([
                'two_factor_secret' => Fortify::currentEncrypter()->encrypt((new Google2FA)->generateSecretKey()),
                'two_factor_confirmed_at' => now(),
            ])->save();

            $this->be($account);
            $this->getJson(route('two-factor.recovery-codes'))->assertUnauthorized();
            $this->assertGuest();
            $this->be($account);
            $this->getJson(route('dashboard'))->assertUnauthorized();
        }
    }

    public function test_password_login_requires_a_server_verified_challenge_after_three_credential_failures(): void
    {
        $user = User::factory()->create();
        config(['services.turnstile.site_key' => 'fixture-site', 'services.turnstile.secret_key' => 'fixture-secret']);
        Http::fake(['challenges.cloudflare.com/*' => Http::response([
            'success' => true, 'action' => 'signin_password', 'hostname' => parse_url(config('app.url'), PHP_URL_HOST),
        ])]);

        for ($i = 0; $i < 3; $i++) {
            $this->from(route('login'))->post(route('login.store'), [
                'email' => $user->email, 'password' => 'incorrecta',
            ])->assertSessionHasErrors('email');
        }
        $this->get(route('login'))->assertOk()->assertSee('data-action="signin_password"', false);
        $credentials = ['email' => $user->email, 'password' => 'password'];
        $this->postJson(route('login.store'), $credentials)->assertUnprocessable()->assertJsonValidationErrors('cf-turnstile-response');
        Http::assertNothingSent();
        $this->assertGuest();
        $this->post(route('login.store'), $credentials + ['cf-turnstile-response' => 'fixture-token'])->assertRedirect(route('dashboard'));
        Http::assertSentCount(1);
        $this->assertAuthenticatedAs($user);
    }

    public function test_incomplete_mfa_setup_can_be_cancelled_and_restarted_with_a_new_key(): void
    {
        $account = User::factory()->create();
        $url = route('account.two-factor');
        $this->actingAs($account)->withSession(['auth.password_confirmed_at' => now()->timestamp]);
        $this->from($url)->post(route('two-factor.enable'))->assertRedirect($url);
        $previous = Fortify::currentEncrypter()->decrypt($account->fresh()->two_factor_secret);
        $this->from($url)->delete(route('two-factor.disable'))->assertRedirect($url);
        $this->assertNull($account->fresh()->two_factor_secret);
        $this->assertNull($account->fresh()->two_factor_recovery_codes);
        $this->from($url)->post(route('two-factor.enable'))->assertRedirect($url);
        $this->assertTrue($previous !== Fortify::currentEncrypter()->decrypt($account->fresh()->two_factor_secret));
    }

    public function test_password_mfa_rejects_old_codes_and_cancels_the_pending_login(): void
    {
        $account = User::factory()->create();
        $engine = new Google2FA;
        $secret = $engine->generateSecretKey();
        $account->forceFill([
            'two_factor_secret' => Fortify::currentEncrypter()->encrypt($secret),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $credentials = ['email' => $account->email, 'password' => 'password'];
        $this->post(route('login.store'), $credentials)->assertRedirect(route('two-factor.login'));
        $this->getJson(route('dashboard'))->assertUnauthorized();
        $expired = $engine->oathTotp($secret, $engine->getTimestamp() - 120);
        $this->postJson(route('two-factor.login.store'), ['code' => $expired])->assertUnprocessable();
        $this->assertGuest();
        $this->post(route('account.challenge.cancel'))->assertRedirect(route('login'));
        $this->get(route('two-factor.login'))->assertRedirect(route('login'));
        $this->post(route('login.store'), $credentials)->assertRedirect(route('two-factor.login'));
        $this->postJson(route('two-factor.login.store'), ['code' => $engine->getCurrentOtp($secret)])->assertNoContent();
        $this->assertAuthenticatedAs($account);
    }

    public function test_recovery_is_neutral_single_use_and_revokes_database_sessions(): void
    {
        config(['session.driver' => 'database']);
        Notification::fake();
        $user = User::factory()->create();
        DB::table('sessions')->insert([
            'id' => 'fixture-existing-session', 'user_id' => $user->id,
            'payload' => base64_encode(serialize([])), 'last_activity' => now()->timestamp,
        ]);
        $known = $this->postJson(route('password.email'), ['email' => $user->email])->assertOk()->json();
        $unknown = $this->postJson(route('password.email'), ['email' => 'ausente@example.test'])->assertOk()->json();
        $this->assertSame($known, $unknown);
        Notification::assertCount(1);
        $token = Notification::sent($user, ResetPassword::class)->sole()->token;
        $payload = ['token' => $token, 'email' => $user->email, 'password' => 'Nueva-clave-ficticia-20', 'password_confirmation' => 'Nueva-clave-ficticia-20'];
        $this->post(route('password.update'), $payload)->assertRedirect(route('login'));
        $this->assertDatabaseMissing('sessions', ['id' => 'fixture-existing-session']);
        $this->postJson(route('password.update'), $payload)->assertUnprocessable();
        $this->assertTrue(Hash::check($payload['password'], $user->fresh()->password));
    }

    public function test_login_and_recovery_are_rate_limited(): void
    {
        Notification::fake();
        for ($i = 0; $i < 5; $i++) {
            $this->postJson(route('login.store'), ['email' => 'acceso@example.test', 'password' => 'ficticia'])->assertUnprocessable();
            $this->postJson(route('password.email'), ['email' => 'recuperacion@example.test'])->assertOk();
        }
        $this->postJson(route('login.store'), ['email' => 'acceso@example.test', 'password' => 'ficticia'])->assertTooManyRequests();
        $this->postJson(route('password.email'), ['email' => 'recuperacion@example.test'])->assertTooManyRequests();
    }

    public function test_expired_password_reset_link_cannot_change_password(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $old = $user->password;
        $this->postJson(route('password.email'), ['email' => $user->email])->assertOk();
        $token = Notification::sent($user, ResetPassword::class)->sole()->token;
        $minutes = config('auth.passwords.users.expire');
        $this->travel($minutes + 1)->minutes();
        $this->postJson(route('password.update'), [
            'email' => $user->email, 'token' => $token,
            'password' => 'Clave-ficticia-tras-expirar', 'password_confirmation' => 'Clave-ficticia-tras-expirar',
        ])->assertUnprocessable();
        $this->assertSame($old, $user->fresh()->password);
    }

    public function test_file_sessions_reject_old_or_missing_fingerprints_but_accept_a_new_login(): void
    {
        config(['session.driver' => 'file', 'session.files' => Storage::fake('session-lab')->path('')]);
        $user = User::factory()->create();
        $guard = Auth::guard('web');
        $loginKey = $guard->getName();
        $old = $guard->hashPasswordForCookie($user->password);
        $password = 'Sesión-ficticia-nueva-69';
        $user->update(['password' => $password]);

        $this->actingAs($user)->withSession([$loginKey => $user->id, 'password_hash_web' => $old])
            ->getJson(route('account.security'))->assertUnauthorized();
        $this->actingAs($user)->withSession([$loginKey => $user->id])
            ->getJson(route('account.security'))->assertUnauthorized();
        $this->post(route('login.store'), ['email' => $user->email, 'password' => $password])->assertRedirect();
        $this->get(route('account.security'))->assertOk()->assertSessionHas('password_hash_web');
    }

    public function test_closing_other_sessions_keeps_the_current_account_authenticated(): void
    {
        config(['session.driver' => 'database']);
        $password = 'Cuenta-ficticia-12';
        $user = User::factory()->create(['password' => $password, 'remember_token' => 'old-fixture-cookie']);
        DB::table('sessions')->insert([
            'id' => 'fixture-other-device', 'user_id' => $user->id,
            'payload' => base64_encode(serialize([])), 'last_activity' => now()->timestamp,
        ]);
        $url = route('account.sessions.close');
        $this->actingAs($user)->postJson($url, ['password' => 'incorrecta'])->assertUnprocessable();
        $this->assertDatabaseHas('sessions', ['id' => 'fixture-other-device']);
        $this->post($url, ['password' => $password])->assertRedirect(route('account.security'));
        $this->assertDatabaseMissing('sessions', ['id' => 'fixture-other-device']);
        $this->assertNotSame('old-fixture-cookie', $user->fresh()->remember_token);
        $this->get(route('account.security'))->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_mfa_requires_recent_password_setup_confirmation_and_a_one_time_recovery_code(): void
    {
        $password = 'Contraseña-ficticia-45';
        $account = User::factory()->create(['password' => $password]);
        $this->actingAs($account)->get(route('account.two-factor'))->assertRedirect(route('password.confirm'));
        $this->post(route('password.confirm.store'), ['password' => $password])->assertRedirect();
        $this->from(route('account.two-factor'))->post(route('two-factor.enable'))->assertRedirect();
        $account->refresh();
        $this->assertNotNull($account->two_factor_secret);
        $this->assertFalse($account->hasEnabledTwoFactorAuthentication());
        $secret = Fortify::currentEncrypter()->decrypt($account->two_factor_secret);
        $this->get(route('account.two-factor'))->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertSee($secret);
        $this->from(route('account.two-factor'))->post(route('two-factor.confirm'), [
            'code' => (new Google2FA())->getCurrentOtp($secret),
        ])->assertRedirect();
        $this->assertTrue($account->fresh()->hasEnabledTwoFactorAuthentication());
        $recovery = $account->fresh()->recoveryCodes()[0];

        $this->post(route('logout'))->assertRedirect();
        $credentials = ['email' => $account->email, 'password' => $password];
        $this->post(route('login.store'), $credentials)->assertRedirect(route('two-factor.login'));
        $this->assertGuest();
        $this->get(route('two-factor.login'))->assertOk();
        $this->postJson(route('two-factor.login.store'), ['recovery_code' => $recovery])->assertNoContent();
        $this->assertAuthenticatedAs($account);
        $this->assertNotContains($recovery, $account->fresh()->recoveryCodes());

        $this->post(route('logout'))->assertRedirect();
        $this->post(route('login.store'), $credentials)->assertRedirect(route('two-factor.login'));
        $this->postJson(route('two-factor.login.store'), ['recovery_code' => $recovery])->assertUnprocessable();
        $this->assertGuest();
        $this->travel(6)->minutes();
        $this->get(route('two-factor.login'))->assertRedirect(route('login'));

        $this->actingAs($account->fresh())->delete(route('two-factor.disable'))->assertRedirect(route('password.confirm'));
        $this->post(route('password.confirm.store'), ['password' => $password])->assertRedirect();
        $this->from(route('account.two-factor'))->delete(route('two-factor.disable'))->assertRedirect();
        $this->assertFalse($account->fresh()->hasEnabledTwoFactorAuthentication());
        $this->assertNull($account->fresh()->two_factor_recovery_codes);
        $this->post(route('logout'))->assertRedirect();
        $this->post(route('login.store'), $credentials)->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($account);
    }
}
