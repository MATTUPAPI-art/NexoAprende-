<?php

namespace Tests\Feature;

use App\Models\ActivityAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProfessionalPanelWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_revocation_invalidates_the_marker_on_previously_loaded_private_pages(): void
    {
        $tutor = User::factory()->tutor()->create();
        $professional = User::factory()->professional()->create();
        $profile = $professional->professionalProfile()->create(['specialty' => 'Apoyo ficticio', 'license_number' => 'CACHÉ-FICTICIA']);
        $child = $tutor->childProfiles()->create(['name' => 'Perfil ficticio sensible', 'age' => 9]);
        $child->professionals()->attach($profile->id);
        $progress = route('professional.child-profiles.progress', $child);
        $dashboard = route('professional.dashboard');

        $this->actingAs($professional)->get($progress)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $previous = $this->get($dashboard)->assertOk()->assertSee($child->name)->assertHeader('Cache-Control', 'no-store, private')
            ->headers->get('X-Lumina-Consent');
        $this->assertNotEmpty($previous);
        $this->get($dashboard)->assertSee($previous);
        $this->actingAs($tutor)->delete(route('child-profiles.professionals.destroy', [$child, $profile]))->assertRedirect();

        $this->actingAs($professional)->get($progress)->assertNotFound();
        $next = $this->get($dashboard)->assertOk()->assertDontSee($child->name)->headers->get('X-Lumina-Consent');
        $this->assertNotSame($previous, $next);
        $this->getJson(route('private-consent.state'))->assertJsonPath('state', $next);
    }

    public function test_consent_connects_publishing_responses_and_activity_tracking_and_can_be_revoked(): void
    {
        Storage::fake('local');
        $tutor = User::factory()->tutor()->create();
        $professional = User::factory()->professional()->create();
        $profile = $professional->professionalProfile()->create(['specialty' => 'Apoyo ficticio', 'license_number' => 'PANEL-FICTICIO']);
        $this->actingAs($professional)->post(route('professional.profile.photo.store'), [
            'image' => UploadedFile::fake()->image('perfil-ficticio.jpg', 40, 40),
        ])->assertRedirect(route('professional.profile.edit'));
        $child = $tutor->childProfiles()->create(['name' => 'Perfil ficticio integrado', 'age' => 10]);
        $consent = route('child-profiles.professionals.store', $child);
        $progress = route('professional.child-profiles.progress', $child);
        $this->actingAs($tutor)->get(route('child-profiles.professionals', [$child, 'public_id' => $profile->public_id]))
            ->assertOk()->assertSee($professional->name);
        $this->actingAs($professional)->get($progress)->assertNotFound();
        $this->actingAs($tutor)->post($consent, [
            'public_id' => $profile->public_id, 'consent' => 1, 'allow_progress' => 1, 'allow_questionnaires' => 1,
        ])->assertRedirect();
        $invitation = \App\Models\ProfessionalConsent::where('child_profile_id', $child->id)->sole();
        $this->actingAs($professional)->get($progress)->assertNotFound();
        $this->post(route('professional.invitations.decide', $invitation), ['decision' => 'accept'])->assertRedirect();
        $this->get($progress)->assertOk();

        $draft = $profile->questionnaires()->create(['title' => 'Cuestionario ficticio integrado', 'visibility' => 'assigned', 'is_active' => true]);
        $question = $draft->questions()->create(['question_text' => 'Pregunta ficticia', 'question_type' => 'written', 'is_required' => true]);
        Storage::fake('local');
        $path = 'questionnaires/images/'.Str::uuid().'.webp';
        Storage::disk('local')->put($path, 'imagen ficticia');
        $question->update(['image_path' => $path]);
        $draft->load('questions.options');
        $this->postJson(route('professional.questionnaires.versions.store', $draft), [
            'manifest' => $draft->draftManifest(), 'lifecycle' => $draft->publicationRevision(null),
        ])->assertCreated();
        $assignmentForm = $this->get(route('professional.questionnaires.edit', $draft))->assertOk();
        $publicationRevision = $draft->publicationRevision($draft->latestPublication());
        $assignmentForm->assertSee($publicationRevision)->assertSee('Asignar cuestionario');
        $this->post(route('professional.questionnaires.assignments.store', $draft), [
            'child_profile_id' => $child->id, 'publication_revision' => $publicationRevision,
        ])->assertRedirect();
        $assignment = $draft->assignments()->sole();
        $this->post(route('professional.activity-assignments.store', $child), ['activity_code' => 'reading-story'])->assertRedirect();
        $activity = ActivityAssignment::sole();
        $activityLaunch = route('child-profiles.activities.reading', [$child, 'assignment' => $activity->id]);
        $media = route('assigned-questionnaires.image', [$assignment, 'q-'.$question->id]);
        $assignmentUrl = route('assigned-questionnaires.show', $assignment);

        $this->actingAs($tutor)->get(route('dashboard'))->assertOk()->assertSee('Cuestionarios asignados')->assertSee('Actividades asignadas');
        $this->get($activityLaunch)->assertOk()->assertSee('data-consent-state', false);
        $this->get($media)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->post(route('assigned-questionnaires.store', $assignment), ['answers' => [$question->id => 'Respuesta ficticia integrada']])
            ->assertRedirect();
        $this->postJson(route('activity-results.store'), [
            'activity_assignment_id' => $activity->id, 'child_profile_id' => $child->id, 'activity_code' => 'reading-story',
            'correct_answers' => 2, 'errors' => 1, 'duration_seconds' => 30, 'level' => 1,
        ])->assertCreated();

        $result = route('professional.questionnaires.results.show', $assignment);
        $this->actingAs($professional)->get($result)->assertOk()->assertSee('Respuesta ficticia integrada');
        $this->get($media)->assertOk();
        $this->get(route('professional.dashboard'))->assertOk()
            ->assertSee(route('professional.child-profiles.progress', $child), false)
            ->assertDontSee('Sesiones completadas por actividad');
        $this->get(route('professional.child-profiles.progress', $child))->assertOk()->assertSee('Completa la historia');
        $this->actingAs($tutor)->delete(route('child-profiles.professionals.destroy', [$child, $profile]))->assertRedirect();
        $this->get($assignmentUrl)->assertNotFound();
        $this->get($activityLaunch)->assertNotFound();
        $this->get($media)->assertNotFound();
        $this->postJson($assignmentUrl, ['answers' => [$question->id => 'Respuesta ficticia integrada']])->assertNotFound();
        $this->postJson(route('activity-results.store'), [
            'activity_assignment_id' => $activity->id, 'child_profile_id' => $child->id, 'activity_code' => 'reading-story',
            'correct_answers' => 2, 'errors' => 1, 'duration_seconds' => 30, 'level' => 1,
        ])->assertNotFound();
        $this->actingAs($professional)->get($result)->assertNotFound();
        $this->get($progress)->assertNotFound();
        $this->get($media)->assertNotFound();
        $this->postJson(route('professional.questionnaires.assignments.store', $draft), ['child_profile_id' => $child->id])->assertNotFound();
        $this->get(route('professional.dashboard'))->assertOk()->assertDontSee($progress, false);
        $this->assertDatabaseCount('questionnaire_responses', 1);
        $this->assertDatabaseCount('activity_results', 1);
    }
}
