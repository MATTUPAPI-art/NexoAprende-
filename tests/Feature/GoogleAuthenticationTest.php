<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Auth\Notifications\VerifyEmail;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Laravel\Fortify\Fortify;
use Tests\TestCase;

class GoogleAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.turnstile.secret_key' => 'fixture-only', 'services.turnstile.site_key' => 'fixture-site']);
        Http::fake([
            'challenges.cloudflare.com/*' => fn ($request) => Http::response($request['response'] === 'expired-fixture' ? [
                'success' => false, 'error-codes' => ['timeout-or-duplicate'],
            ] : [
                'success' => true, 'action' => 'signup_google', 'hostname' => parse_url(config('app.url'), PHP_URL_HOST),
            ], $request['response'] === 'expired-fixture' ? 400 : 200),
        ]);
    }

    public function test_google_redirect_is_available_to_guests(): void
    {
        Socialite::fake('google');

        $this->get(route('auth.google.redirect'))
            ->assertRedirect();
    }

    public function test_redirect_requests_google_account_selection(): void
    {
        config([
            'services.google.client_id' => 'synthetic-client',
            'services.google.client_secret' => 'synthetic-secret',
            'services.google.redirect' => route('auth.google.callback'),
        ]);
        $response = $this->get(route('auth.google.redirect'))->assertRedirect();
        parse_str((string) parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->assertSame('select_account', $query['prompt']);
        $this->assertNotEmpty($query['state']);
        $this->assertSame('accounts.google.com', parse_url($response->headers->get('Location'), PHP_URL_HOST));
        $this->get(route('auth.google.callback', ['state' => 'invalid-fixture-state', 'code' => 'fixture-code']))
            ->assertRedirect(route('login'))->assertSessionHasErrors('google')->assertSessionHas('state', $query['state']);
        $this->assertGuest();
    }

    public function test_link_requires_an_existing_session_with_recent_password_confirmation(): void
    {
        $account = User::factory()->create(['email' => 'vinculo@example.test']);
        Socialite::fake('google', $this->googleUser('google-link-fixture', $account->email, 'Cuenta ficticia'));
        $this->actingAs($account)->get(route('account.google.link'))->assertRedirect(route('password.confirm'));
        $this->withSession(['auth.password_confirmed_at' => now()->timestamp])->get(route('account.google.link'))->assertRedirect();
        $this->get(route('auth.google.callback'))->assertRedirect(route('account.security'));
        $this->assertSame('google-link-fixture', $account->fresh()->google_id);
    }

    public function test_google_signin_does_not_skip_mfa_or_replace_the_local_email(): void
    {
        $account = User::factory()->professional()->create(['google_id' => 'google-mfa-fixture', 'email' => 'local@example.test']);
        $engine = new \PragmaRX\Google2FA\Google2FA;
        $secret = $engine->generateSecretKey();
        $account->forceFill([
            'two_factor_secret' => Fortify::currentEncrypter()->encrypt($secret),
            'two_factor_confirmed_at' => now(),
        ])->save();
        Socialite::fake('google', $this->googleUser($account->google_id, 'distinto@example.test', 'Cuenta ficticia'));
        $this->get(route('auth.google.callback'))->assertRedirect(route('two-factor.login'));
        $this->assertGuest();
        $this->getJson(route('account.security'))->assertUnauthorized();
        $this->assertSame('local@example.test', $account->fresh()->email);
        $this->get(route('two-factor.login'))->assertOk();
        $code = $engine->getCurrentOtp($secret);
        $this->postJson(route('two-factor.login.store'), ['code' => $code])->assertNoContent();
        $this->assertAuthenticatedAs($account);
        $this->get(route('account.security'))->assertOk()->assertSessionHas('auth.mfa_proof');
    }

    public function test_new_google_accounts_can_register_sequentially_after_a_rejected_token(): void
    {
        foreach (['first', 'second'] as $identity) {
            Socialite::fake('google', $this->googleUser($identity, $identity.'@gmail.com', 'Cuenta ficticia'));
            $this->get(route('auth.google.redirect'))->assertRedirect();
            $this->get(route('auth.google.callback'))->assertRedirect(route('auth.google.complete'));
            $payload = [
                'name' => 'Cuenta ficticia', 'password' => 'Clave-ficticia-2026',
                'password_confirmation' => 'Clave-ficticia-2026', 'terms' => '1',
                'cf-turnstile-response' => 'expired-fixture',
            ];
            $this->from(route('auth.google.complete'))->post(route('auth.google.complete.store'), $payload)
                ->assertRedirect(route('auth.google.complete'))->assertSessionHasErrors('cf-turnstile-response')
                ->assertSessionHas('google_registration.google_id', $identity)
                ->assertSessionMissing('_old_input.cf-turnstile-response');
            $this->assertDatabaseMissing('users', ['google_id' => $identity]);
            $payload['cf-turnstile-response'] = 'fresh-'.$identity;
            $this->post(route('auth.google.complete.store'), $payload)->assertRedirect(route('dashboard'));
            $this->assertAuthenticatedAs(User::where('google_id', $identity)->sole());
            $this->post(route('logout'))->assertRedirect();
        }

        $this->assertDatabaseCount('users', 2);
        $this->get(route('auth.google.callback'))->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs(User::where('google_id', 'second')->sole());
        $this->assertDatabaseCount('users', 2);
        Http::assertSentCount(4);
    }

    public function test_google_registration_for_a_third_party_address_requires_local_email_verification(): void
    {
        Notification::fake();
        Socialite::fake('google', $this->googleUser('google-third-party', 'externo@example.test', 'Cuenta ficticia'));
        $this->get(route('auth.google.callback'))->assertRedirect(route('auth.google.complete'));
        $this->post(route('auth.google.complete.store'), [
            'name' => 'Cuenta ficticia', 'password' => 'Clave-ficticia-2026', 'password_confirmation' => 'Clave-ficticia-2026',
            'terms' => '1', 'cf-turnstile-response' => 'fixture-token',
        ])->assertRedirect(route('verification.notice'));
        $account = User::where('google_id', 'google-third-party')->sole();
        $this->assertFalse($account->hasVerifiedEmail());
        Notification::assertSentTo($account, VerifyEmail::class);
    }

    public function test_professional_google_redirect_is_available_to_guests(): void
    {
        Socialite::fake('google');

        $this->get(route('auth.google.professional.redirect'))
            ->assertRedirect()
            ->assertSessionHas(
                'google_account_type',
                'professional'
            );
    }

    public function test_new_google_user_is_sent_to_completion_form(): void
    {
        Socialite::fake(
            'google',
            $this->googleUser(
                id: 'google-new-123',
                email: 'madre@example.com',
                name: 'María Pérez'
            )
        );

        $response = $this->get(
            route('auth.google.callback')
        );

        $response
            ->assertRedirect(route('auth.google.complete'))
            ->assertSessionHas(
                'google_registration',
                function (array $registration): bool {
                    return $registration['google_id']
                            === 'google-new-123'
                        && $registration['email']
                            === 'madre@example.com'
                        && $registration['name']
                            === 'María Pérez'
                        && $registration['account_type']
                            === 'tutor';
                }
            );

        $this->assertGuest();

        $this->assertDatabaseMissing('users', [
            'email' => 'madre@example.com',
        ]);
    }

    public function test_new_professional_google_user_keeps_account_type(): void
    {
        Socialite::fake(
            'google',
            $this->googleUser(
                id: 'google-professional-123',
                email: 'profesional@example.com',
                name: 'Laura Profesional'
            )
        );

        $response = $this
            ->withSession([
                'google_account_type' => 'professional',
            ])
            ->get(route('auth.google.callback'));

        $response
            ->assertRedirect(route('auth.google.complete'))
            ->assertSessionHas(
                'google_registration',
                function (array $registration): bool {
                    return $registration['google_id']
                            === 'google-professional-123'
                        && $registration['email']
                            === 'profesional@example.com'
                        && $registration['account_type']
                            === 'professional';
                }
            );

        $this->assertGuest();

        $this->assertDatabaseMissing('users', [
            'email' => 'profesional@example.com',
        ]);
    }

    public function test_professional_completion_form_displays_professional_fields(): void
    {
        $pendingRegistration = [
            'google_id' => 'google-professional-form',
            'name' => 'Profesional de prueba',
            'email' => 'profesional-form@example.com',
            'avatar_url' => 'https://example.com/avatar.png',
            'account_type' => 'professional',
            'expires' => now()->timestamp + 600,
        ];

        $this
            ->withSession([
                'google_registration' => $pendingRegistration,
            ])
            ->get(route('auth.google.complete'))
            ->assertOk()
            ->assertSee('Completa tu perfil profesional')
            ->assertSee('data-security-widget data-action="signup_google"', false)
            ->assertDontSee('class="cf-turnstile"', false)
            ->assertSee('Especialidad')
            ->assertSee('Número de matrícula')
            ->assertSee('Años de experiencia')
            ->assertSee('Presentación profesional');
    }

    public function test_google_registration_creates_verified_tutor(): void
    {
        $pendingRegistration = [
            'google_id' => 'google-parent-456',
            'name' => 'Padre de familia',
            'email' => 'padre@example.com',
            'avatar_url' => 'https://example.com/avatar.png',
            'account_type' => 'tutor',
            'expires' => now()->timestamp + 600,
            'authoritative_email' => true,
        ];

        $response = $this
            ->withSession([
                'google_registration' => $pendingRegistration,
            ])
            ->post(
                route('auth.google.complete.store'),
                [
                    'name' => 'Carlos Mendoza',
                    'password' => 'Clave-segura-2026',
                    'password_confirmation' => 'Clave-segura-2026',
                    'terms' => '1',
                    'cf-turnstile-response' => 'fixture-token',
                ]
            );

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $user = User::query()
            ->where('email', 'padre@example.com')
            ->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertSame('tutor', $user->role);

        $this->assertSame(
            'google-parent-456',
            $user->google_id
        );

        $this->assertNotNull(
            $user->email_verified_at
        );

        $this->assertTrue(
            Hash::check(
                'Clave-segura-2026',
                $user->password
            )
        );

        $this->assertFalse(
            session()->has('google_registration')
        );
    }

    public function test_google_registration_creates_verified_professional(): void
    {
        $pendingRegistration = [
            'google_id' => 'google-professional-456',
            'name' => 'Profesional de Google',
            'email' => 'psicopedagoga@example.com',
            'avatar_url' => 'https://example.com/professional.png',
            'account_type' => 'professional',
            'expires' => now()->timestamp + 600,
            'authoritative_email' => true,
        ];

        $response = $this
            ->withSession([
                'google_registration' => $pendingRegistration,
            ])
            ->post(
                route('auth.google.complete.store'),
                [
                    'name' => 'Andrea Salazar',
                    'specialty' => 'Psicopedagogía',
                    'license_number' => 'PSP-GOOGLE-001',
                    'years_experience' => 6,
                    'biography' => 'Experiencia en apoyo educativo infantil.',
                    'password' => 'Clave-profesional-2026',
                    'password_confirmation' => 'Clave-profesional-2026',
                    'terms' => '1',
                    'cf-turnstile-response' => 'fixture-token',
                ]
            );

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(
                route('professional.dashboard')
            );

        $professional = User::query()
            ->where(
                'email',
                'psicopedagoga@example.com'
            )
            ->firstOrFail();

        $this->assertAuthenticatedAs($professional);

        $this->assertSame(
            'professional',
            $professional->role
        );

        $this->assertSame(
            'google-professional-456',
            $professional->google_id
        );

        $this->assertNotNull(
            $professional->email_verified_at
        );

        $this->assertTrue(
            Hash::check(
                'Clave-profesional-2026',
                $professional->password
            )
        );

        $this->assertDatabaseHas(
            'professional_profiles',
            [
                'user_id' => $professional->id,
                'specialty' => 'Psicopedagogía',
                'license_number' => 'PSP-GOOGLE-001',
                'years_experience' => 6,
                'biography' =>
                    'Experiencia en apoyo educativo infantil.',
            ]
        );

        $this->assertFalse(
            session()->has('google_registration')
        );
    }

    public function test_matching_email_cannot_sign_in_or_link_an_existing_account(): void
    {
        $user = User::factory()
            ->unverified()
            ->create([
                'email' => 'tutor@example.com',
                'role' => 'tutor',
                'google_id' => null,
            ]);

        Socialite::fake(
            'google',
            $this->googleUser(
                id: 'google-existing-789',
                email: 'tutor@example.com',
                name: 'Tutor existente'
            )
        );

        $response = $this->get(
            route('auth.google.callback')
        );

        $response->assertRedirect(route('login'))->assertSessionHasErrors('google');

        $user->refresh();

        $this->assertGuest();
        $this->assertNull($user->google_id);
        $this->assertNull($user->email_verified_at);
    }

    public function test_existing_professional_keeps_professional_role(): void
    {
        $professional = User::factory()
            ->create([
                'email' => 'existing-professional@example.com',
                'role' => 'professional',
                'google_id' => 'google-existing-professional',
            ]);

        $professional->professionalProfile()->create([
            'specialty' => 'Psicología educativa',
            'license_number' => 'PSI-EXISTING-001',
            'years_experience' => 4,
            'biography' => 'Profesional previamente registrado.',
        ]);

        Socialite::fake(
            'google',
            $this->googleUser(
                id: 'google-existing-professional',
                email: 'existing-professional@example.com',
                name: 'Profesional existente'
            )
        );

        $response = $this
            ->withSession([
                'google_account_type' => 'professional',
            ])
            ->get(route('auth.google.callback'));

        $response->assertRedirect(
            route('professional.dashboard')
        );

        $professional->refresh();

        $this->assertAuthenticatedAs($professional);

        $this->assertSame(
            'professional',
            $professional->role
        );

        $this->assertSame(
            'google-existing-professional',
            $professional->google_id
        );

        $this->assertNotNull(
            $professional->email_verified_at
        );

        $this->assertDatabaseHas(
            'professional_profiles',
            [
                'user_id' => $professional->id,
                'license_number' => 'PSI-EXISTING-001',
            ]
        );
    }

    public function test_google_cannot_replace_another_google_identity(): void
    {
        User::factory()->create([
            'email' => 'protegido@example.com',
            'google_id' => 'original-google-id',
        ]);

        Socialite::fake(
            'google',
            $this->googleUser(
                id: 'different-google-id',
                email: 'protegido@example.com',
                name: 'Intento diferente'
            )
        );

        $response = $this->get(
            route('auth.google.callback')
        );

        $response
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();

        $this->assertDatabaseHas('users', [
            'email' => 'protegido@example.com',
            'google_id' => 'original-google-id',
        ]);
    }

    public function test_unverified_google_email_is_rejected(): void
    {
        Socialite::fake(
            'google',
            $this->googleUser(
                id: 'google-unverified-123',
                email: 'unverified@example.com',
                name: 'Correo no verificado',
                verified: false
            )
        );

        $response = $this->get(
            route('auth.google.callback')
        );

        $response
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();

        $this->assertDatabaseMissing('users', [
            'email' => 'unverified@example.com',
        ]);
    }

    public function test_completion_requires_pending_google_session(): void
    {
        $this->get(route('auth.google.complete'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->post(
            route('auth.google.complete.store'),
            [
                'name' => 'Usuario inválido',
                'password' => 'Clave-segura-2026',
                'password_confirmation' =>
                    'Clave-segura-2026',
                'terms' => '1',
            ]
        )
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
    }

    private function googleUser(
        string $id,
        string $email,
        string $name,
        bool $verified = true
    ): SocialiteUser {
        return (new SocialiteUser())
            ->map([
                'id' => $id,
                'name' => $name,
                'email' => $email,
                'avatar' =>
                    'https://example.com/avatar.png',
            ])
            ->setRaw([
                'id' => $id,
                'name' => $name,
                'email' => $email,
                'verified_email' => $verified,
                'picture' =>
                    'https://example.com/avatar.png',
            ]);
    }
}
