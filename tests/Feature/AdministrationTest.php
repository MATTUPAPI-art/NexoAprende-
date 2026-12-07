<?php

namespace Tests\Feature;

use App\Http\Middleware\RequirePrivilegedMfa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdministrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_autonomy_can_be_offered_in_the_panel_and_is_audited(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $tutor = User::factory()->create();
        $recipient = User::factory()->create();
        $profile = $tutor->childProfiles()->create(['name' => 'Mayor ficticio', 'age' => 18]);
        $action = route('admin.autonomy.offer');
        $input = ['profile_id' => $profile->id, 'recipient_id' => $recipient->id, 'verified' => '1'];
        $this->actingAs($tutor)->post($action, $input)->assertForbidden();
        $this->authenticateAdmin($admin);
        $this->post($action, array_replace($input, ['verified' => '0']))->assertSessionHasErrors('verified');
        $this->post($action, $input)->assertRedirect(route('admin.dashboard'));
        $this->assertDatabaseHas('student_autonomy_transfers', ['child_profile_id' => $profile->id, 'recipient_id' => $recipient->id]);
        $this->assertDatabaseHas('administrative_events', ['actor_id' => $admin->id, 'action' => 'autonomy.offer']);
        $this->assertSame($tutor->id, $profile->fresh()->user_id);
    }

    public function test_administration_requires_role_mfa_and_recent_password_without_student_records(): void
    {
        $tutor = User::factory()->create();
        $profile = $tutor->childProfiles()->create(['name' => 'Dato ficticio del estudiante', 'age' => 9]);
        $this->actingAs($tutor)->get(route('admin.dashboard'))->assertForbidden();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->be($admin)->get(route('admin.dashboard'))->assertRedirect(route('account.two-factor'));
        $this->authenticateAdmin($admin, false);
        $this->get(route('admin.dashboard'))->assertOk()->assertDontSee($profile->name);
        $this->get(route('child-profiles.progress', $profile))->assertForbidden();
        $this->put(route('admin.account', $tutor), ['decision' => 'suspend'])->assertRedirect(route('password.confirm'));
        $this->withSession(['auth.password_confirmed_at' => now()->timestamp]);
        $this->put(route('admin.account', $admin), ['decision' => 'suspend'])->assertForbidden();
        $this->put(route('admin.account', $tutor), ['decision' => 'role', 'role' => 'admin'])->assertSessionHasErrors('role');
    }

    public function test_account_mutations_expire_sessions_and_game_settings_apply(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $tutor = User::factory()->create();
        $profile = $tutor->childProfiles()->create(['name' => 'Perfil ficticio en prueba', 'age' => 10]);
        $this->authenticateAdmin($admin);
        $this->put(route('admin.account', $tutor), ['decision' => 'suspend'])->assertRedirect(route('admin.dashboard'));
        $this->assertTrue($tutor->fresh()->isSuspended());
        $this->put(route('admin.activity', 'reading-story'), ['enabled' => '0'])->assertRedirect(route('admin.dashboard'));
        $this->assertDatabaseHas('administrative_events', ['actor_id' => $admin->id, 'action' => 'account.suspend']);
        $this->actingAs($tutor->fresh())->get(route('dashboard'))->assertRedirect(route('login'));
        $this->authenticateAdmin($admin);
        $this->put(route('admin.account', $tutor), ['decision' => 'restore'])->assertRedirect(route('admin.dashboard'));
        $this->actingAs($tutor->fresh())->post(route('student.games.start', $profile), ['game' => 'reading-story', 'level' => 1])->assertConflict();
        $this->assertSame(2, (int) $tutor->fresh()->access_revision);
    }

    private function authenticateAdmin(User $admin, bool $confirmed = true): void
    {
        $admin->forceFill(['two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'), 'two_factor_confirmed_at' => now()])->save();
        $this->actingAs($admin)->withSession(['auth.mfa_proof' => RequirePrivilegedMfa::proof($admin),
            'auth.password_confirmed_at' => $confirmed ? now()->timestamp : 0]);
    }
}
