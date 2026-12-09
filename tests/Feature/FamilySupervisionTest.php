<?php

namespace Tests\Feature;

use App\Models\ProfessionalConsent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class FamilySupervisionTest extends TestCase
{
    use RefreshDatabase;

    public function test_supervised_session_only_uses_one_profile_and_requires_tutor_password_to_leave(): void
    {
        $tutor = User::factory()->tutor()->create();
        $first = $tutor->childProfiles()->create(['name' => 'Perfil ficticio activo', 'age' => 8]);
        $sibling = $tutor->childProfiles()->create(['name' => 'Otro perfil ficticio', 'age' => 14]);
        $otherTutor = User::factory()->tutor()->create();
        $other = $otherTutor->childProfiles()->create(['name' => 'Perfil ficticio ajeno', 'age' => 9]);

        $this->actingAs($tutor)->post(route('student.start', $other))->assertNotFound();
        $this->post(route('student.start', $first))->assertRedirect(route('student.supervised'))
            ->assertCookieExpired(Auth::guard('web')->getRecallerName());
        $this->get(route('dashboard'))->assertRedirect(route('student.supervised'));
        $this->get(route('student.supervised'))->assertOk()->assertSee($first->name)->assertDontSee($sibling->name);
        $this->get(route('child-profiles.activities.attention', $first))->assertOk();
        $this->get(route('child-profiles.activities.attention', $sibling))->assertForbidden();
        $this->get(route('child-profiles.professionals', $first))->assertForbidden();
        $this->get(route('account.security'))->assertForbidden()->assertSee(route('student.exit'));
        $this->get(route('student.exit'))->assertOk()->assertSee(route('student.leave'));
        $this->post(route('student.start', $sibling))->assertForbidden();
        $this->postJson(route('activity-results.store'), ['child_profile_id' => $sibling->id])->assertForbidden();
        $this->postJson(route('activity-results.store'), [
            'child_profile_id' => $first->id, 'activity_code' => 'attention-dogs',
            'correct_answers' => 3, 'errors' => 1, 'duration_seconds' => 20, 'level' => 1,
        ])->assertCreated();
        $this->postJson(route('student.leave'), ['password' => 'incorrecta'])->assertUnprocessable();
        $this->get(route('child-profiles.edit', $first))->assertForbidden();
        $this->post(route('student.leave'), ['password' => 'password'])->assertRedirect(route('dashboard'));
        $this->get(route('child-profiles.edit', $first))->assertOk();
    }

    public function test_missing_supervised_profile_has_a_password_protected_exit(): void
    {
        $tutor = User::factory()->tutor()->create();
        $this->actingAs($tutor)->withSession(['student.supervision' => ['tutor' => $tutor->id, 'profile' => 999999]]);
        $this->get(route('student.supervised'))->assertOk()->assertSee(route('student.exit'));
        $this->get(route('account.security'))->assertNotFound()->assertSee(route('student.exit'));
        $this->from(route('student.exit'))->post(route('student.leave'), ['password' => 'incorrecta'])
            ->assertRedirect(route('student.exit'))->assertSessionHasErrors('password');
        $this->get(route('dashboard'))->assertRedirect(route('student.supervised'));
        $this->post(route('student.leave'), ['password' => 'password'])->assertRedirect(route('dashboard'));
    }

    public function test_routine_is_optional_and_counts_only_the_selected_profiles_activity(): void
    {
        $tutor = User::factory()->tutor()->create();
        $other = User::factory()->tutor()->create();
        $child = $tutor->childProfiles()->create(['name' => 'Rutina ficticia', 'age' => 12]);
        $sibling = $tutor->childProfiles()->create(['name' => 'Perfil ficticio', 'age' => 12]);
        $first = route('child-profiles.routine', $child);
        $update = route('child-profiles.routine.update', $child);
        $data = ['action' => 'save', 'activity' => 'memory-pairs', 'weekly_target' => 3];

        $this->actingAs($other)->putJson($update, $data)->assertNotFound();
        $this->actingAs($tutor)->putJson($update, array_replace($data, ['activity' => 'unknown']))->assertUnprocessable();
        $this->put($update, $data)->assertRedirect($first);
        $result = ['activity_code' => 'memory-pairs', 'correct_answers' => 3, 'errors' => 1, 'attempts' => 4, 'duration_seconds' => 20, 'level' => 1, 'completed' => true];
        $child->activityResults()->create($result);
        $sibling->activityResults()->create($result);
        $this->get($first)->assertOk()->assertSee('1 de 3 sesiones');
        $this->put($update, ['action' => 'clear'])->assertRedirect($first);
        $this->assertNull($child->fresh()->routine_activity);
    }

    public function test_scope_is_explicit_and_can_only_be_accepted_by_the_invited_professional(): void
    {
        Storage::fake('local');
        $tutor = User::factory()->tutor()->create();
        $professional = User::factory()->professional()->create();
        $profile = $professional->professionalProfile()->create(['specialty' => 'Apoyo', 'license_number' => 'CONSENT-FIX']);
        $this->actingAs($professional)->post(route('professional.profile.photo.store'), [
            'image' => UploadedFile::fake()->image('perfil-ficticio.jpg', 40, 40),
        ])->assertRedirect(route('professional.profile.edit'));
        $other = User::factory()->professional()->create();
        $other->professionalProfile()->create(['specialty' => 'Apoyo', 'license_number' => 'CONSENT-OTHER']);
        $child = $tutor->childProfiles()->create(['name' => 'Perfil confidencial ficticio', 'age' => 8]);
        $store = route('child-profiles.professionals.store', $child);
        $progress = route('professional.child-profiles.progress', $child);
        $data = ['public_id' => $profile->public_id, 'consent' => 1, 'allow_questionnaires' => 1];

        $this->actingAs($tutor)->postJson($store, ['public_id' => $profile->public_id])->assertUnprocessable()
            ->assertJsonValidationErrors('consent');
        $this->post($store, $data)->assertRedirect();
        $invitation = ProfessionalConsent::sole();
        $decision = route('professional.invitations.decide', $invitation);
        $this->postJson($store, $data)->assertConflict();
        $this->assertDatabaseCount('child_profile_professional', 0);
        $this->get(route('child-profiles.professionals', $child))->assertOk()->assertSee('Pendiente de aceptación');
        $this->actingAs($other)->postJson($decision, ['decision' => 'accept'])->assertNotFound();
        $this->actingAs($professional)->get(route('professional.invitations'))->assertOk()->assertDontSee($child->name);
        $this->post($decision, ['decision' => 'accept'])->assertRedirect();
        $this->get($progress)->assertNotFound();
        $this->postJson(route('professional.activity-assignments.store', $child), ['activity_code' => 'attention-dogs'])->assertNotFound();
        $this->assertDatabaseHas('child_profile_professional', [
            'child_profile_id' => $child->id, 'professional_profile_id' => $profile->id, 'allow_progress' => false, 'allow_questionnaires' => true,
        ]);
        $this->actingAs($tutor)->delete(route('child-profiles.professionals.destroy', [$child, $profile]))->assertRedirect();
        $this->assertDatabaseCount('child_profile_professional', 0);
        $this->assertSame('revoked', $invitation->fresh()->status);
        $this->get(route('child-profiles.professionals', $child))->assertOk()->assertSee('Retirado por el tutor');
        $this->actingAs($professional)->postJson($decision, ['decision' => 'accept'])->assertConflict();
    }
}
