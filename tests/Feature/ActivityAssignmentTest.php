<?php

namespace Tests\Feature;

use App\Models\ActivityAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_tutor_completes_an_assigned_activity_using_its_actual_game(): void
    {
        [$tutor, $professional, $profile] = $this->people();
        $assignUrl = route('professional.activity-assignments.store', $profile);
        $this->actingAs($professional)->get(route('professional.child-profiles.progress', $profile))->assertOk()
            ->assertSee('Asignar una actividad educativa');
        $this->post($assignUrl, ['activity_code' => 'attention-dogs', 'instructions' => 'Explora con calma'])->assertRedirect();
        $this->post($assignUrl, ['activity_code' => 'attention-dogs'])->assertRedirect();
        $record = ActivityAssignment::sole();
        $this->actingAs($tutor)->get(route('activity-assignments.index', $profile))->assertOk()
            ->assertSee('Explora con calma')->assertSee('Iniciar actividad');
        $launch = route('child-profiles.activities.attention', [$profile, 'assignment' => $record->id]);
        $this->get($launch)->assertOk()->assertSee('activity_assignment_id: '.$record->id, false);
        $this->get(route('child-profiles.activities.memory', [$profile, 'assignment' => $record->id]))->assertNotFound();
        $body = $this->body($profile->id, $record->id);
        $resultUrl = route('activity-results.store');
        $first = $this->postJson($resultUrl, $body)->assertCreated()->json('result_id');
        $this->postJson($resultUrl, $body)->assertOk()->assertJsonPath('result_id', $first);
        $this->postJson($resultUrl, array_replace($body, ['errors' => 4]))->assertConflict();
        $this->assertDatabaseCount('activity_results', 1);
        $this->assertSame($first, $record->fresh()->activity_result_id);
        $this->get(route('activity-assignments.index', $profile))->assertOk()->assertSee('Completada')->assertDontSee('Iniciar actividad');
        $progress = route('professional.child-profiles.progress', $profile);
        $this->actingAs($professional)->get(route('professional.dashboard'))->assertOk()->assertSee($progress, false);
        $this->get($progress)->assertOk()->assertSee('Encuentra los perros: 1 sesiones');
        $this->delete(route('professional.activity-assignments.withdraw', [$profile, $record]))->assertConflict();
    }

    public function test_dashboard_and_assignments_exclude_profiles_after_revocation(): void
    {
        [$tutor, $professional, $profile, $recordOwner] = $this->people();
        $assignUrl = route('professional.activity-assignments.store', $profile);
        $this->actingAs($tutor)->post($assignUrl, ['activity_code' => 'attention-dogs'])->assertForbidden();
        $other = User::factory()->tutor()->create();
        $otherChild = $other->childProfiles()->create(['name' => 'Perfil no autorizado', 'age' => 10]);
        $this->actingAs($professional)->post(route('professional.activity-assignments.store', $otherChild), ['activity_code' => 'attention-dogs'])->assertNotFound();
        $this->post($assignUrl, ['activity_code' => 'attention-dogs'])->assertRedirect();
        $record = ActivityAssignment::sole();
        $this->actingAs($other)->get(route('activity-assignments.index', $profile))->assertNotFound();
        $this->actingAs($tutor)->postJson(route('activity-results.store'), array_replace($this->body($profile->id, $record->id), ['activity_assignment_id' => null]))
            ->assertCreated();
        $progress = route('professional.child-profiles.progress', $profile);
        $this->actingAs($professional)->get(route('professional.dashboard'))->assertOk()->assertSee($progress, false);
        $this->get($progress)->assertOk()->assertSee('Encuentra los perros: 1 sesiones');
        $this->actingAs($tutor)->delete(route('child-profiles.professionals.destroy', [$profile, $recordOwner]))->assertRedirect();
        $this->get(route('activity-assignments.index', $profile))->assertOk()->assertDontSee('Iniciar actividad');
        $this->postJson(route('activity-results.store'), $this->body($profile->id, $record->id))->assertNotFound();
        $this->actingAs($professional)->get(route('professional.dashboard'))->assertOk()
            ->assertDontSee($progress, false)->assertDontSee($profile->name);
        $this->get($progress)->assertNotFound();
        $this->post($assignUrl, ['activity_code' => 'attention-dogs'])->assertNotFound();
    }

    public function test_pending_assignment_can_be_withdrawn_and_reassigned(): void
    {
        [$tutor, $professional, $profile] = $this->people();
        $assignUrl = route('professional.activity-assignments.store', $profile);
        $this->actingAs($professional)->post($assignUrl, ['activity_code' => 'attention-dogs'])->assertRedirect();
        $record = ActivityAssignment::sole();
        $this->delete(route('professional.activity-assignments.withdraw', [$profile, $record]))->assertRedirect();
        $this->post($assignUrl, ['activity_code' => 'attention-dogs'])->assertRedirect();
        $this->assertNotNull($record->fresh()->withdrawn_at);
        $this->assertDatabaseCount('activity_assignments', 2);
        $this->actingAs($tutor)->postJson(route('activity-results.store'), $this->body($profile->id, $record->id))->assertNotFound();
        $this->assertDatabaseCount('activity_results', 0);
    }

    private function people(): array
    {
        $tutor = User::factory()->tutor()->create();
        $professional = User::factory()->professional()->create();
        $profile = $tutor->childProfiles()->create(['name' => 'Perfil autorizado ficticio', 'age' => 9]);
        $recordOwner = $professional->professionalProfile()->create(['specialty' => 'Apoyo ficticio', 'license_number' => 'ACT-FICTICIA']);
        $profile->professionals()->attach($recordOwner);
        return [$tutor, $professional, $profile, $recordOwner];
    }

    private function body(int $profile, int $assignment): array
    {
        return [
            'child_profile_id' => $profile, 'activity_assignment_id' => $assignment, 'activity_code' => 'attention-dogs',
            'correct_answers' => 3, 'errors' => 1, 'duration_seconds' => 20, 'level' => 1,
        ];
    }
}
