<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\QuestionnairePublishing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuestionnaireResponseTest extends TestCase
{
    use RefreshDatabase;

    public function test_supervised_submission_validates_all_types_and_is_idempotent(): void
    {
        [$tutor, $owner, $child, $draft, $assignment, $answers] = $this->fixture();
        $url = route('assigned-questionnaires.show', $assignment);
        $result = route('professional.questionnaires.results.show', $assignment);
        $responses = route('professional.questionnaires.responses.index', $draft);
        $this->actingAs($owner)->get($responses)->assertOk()->assertViewHas('state', 'empty');
        $unpublished = $owner->professionalProfile->questionnaires()->create(['title' => 'Borrador ficticio']);
        $this->get(route('professional.questionnaires.responses.index', $unpublished))->assertOk()->assertViewHas('state', 'draft');
        $this->get($result)->assertOk()->assertViewHas('state', 'empty');
        $this->actingAs($tutor)->get(route('assigned-questionnaires.index', $child))->assertOk()->assertSee('Pendiente');
        $this->get($url)->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertSee('Guardar respuestas');

        $invalid = $answers;
        foreach (array_keys($answers) as $index => $id) {
            $invalid[$id] = [[], 42, 123456, [$answers[$id][0] ?? null, $answers[$id][0] ?? null], 123456, 123456, 11, 0, '2026-02-30', '24:00'][$index];
        }
        $this->postJson($url, ['answers' => $invalid])->assertUnprocessable()
            ->assertJsonValidationErrors(array_map(fn ($id) => 'answers.'.$id, array_keys($answers)));
        $this->post($url, ['answers' => [array_key_first($answers) => 'Propuesta temporal']])
            ->assertUnprocessable()->assertSee('Propuesta temporal')->assertSessionMissing('_old_input.answers');
        $this->assertDatabaseCount('questionnaire_responses', 0);
        $draft->update(['title' => 'Borrador cambiado']);
        $this->post($url, ['answers' => $answers])->assertRedirect($url);
        $this->assertNotNull($assignment->fresh()->completed_at);
        $this->post($url, ['answers' => $answers])->assertRedirect($url);
        $this->postJson($url, ['answers' => array_replace($answers, [array_key_first($answers) => 'Texto posterior'])])->assertConflict();
        $this->assertDatabaseCount('questionnaire_responses', 1);
        $this->assertDatabaseCount('activity_results', 0);
        $this->assertSame($assignment->questionnaire_version_id, $assignment->response()->sole()->questionnaire_version_id);
        $this->actingAs($owner)->get($result)->assertOk()->assertSee('Cuestionario ficticio')->assertDontSee('Borrador cambiado')
            ->assertSee('Respuestas registradas')->assertSee('Texto ficticio');
        $this->get($responses)->assertOk()->assertViewHas('state', 'available')->assertSee('Cuestionario ficticio');
        $child->professionals()->detach($owner->professionalProfile->id);
        $this->get($responses)->assertOk()->assertViewHas('state', 'restricted')->assertDontSee($child->name);
    }

    public function test_revocation_and_role_checks_cover_writes_results_and_media(): void
    {
        [$tutor, $owner, $child, , $assignment, $answers] = $this->fixture();
        $url = route('assigned-questionnaires.show', $assignment);
        $result = route('professional.questionnaires.results.show', $assignment);
        $media = route('assigned-questionnaires.image', [$assignment, 'q-1']);
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->tutor()->create())->get($url)->assertNotFound();
        $this->postJson($url, ['answers' => $answers])->assertNotFound();
        $this->actingAs($owner)->postJson($url, ['answers' => $answers])->assertForbidden();
        $this->actingAs($tutor)->post($url, ['answers' => $answers])->assertRedirect();
        $this->get($result)->assertForbidden();
        $child->professionals()->detach($owner->professionalProfile->id);
        $this->get($url)->assertNotFound();
        $this->postJson($url, ['answers' => $answers])->assertNotFound();
        $this->get($media)->assertNotFound();
        $this->actingAs($owner)->get($result)->assertNotFound();
        $this->get($media)->assertNotFound();
        $this->assertDatabaseCount('questionnaire_responses', 1);
    }

    public function test_progress_scope_does_not_restore_questionnaire_or_media_access_and_supervision_is_profile_specific(): void
    {
        [$tutor, $owner, $child, , $assignment, $answers] = $this->fixture();
        $otherProfile = $tutor->childProfiles()->create(['name' => 'Otro perfil ficticio', 'age' => 9]);
        $url = route('assigned-questionnaires.show', $assignment);
        $media = route('assigned-questionnaires.image', [$assignment, 'q-1']);
        $result = route('professional.questionnaires.results.show', $assignment);
        $this->actingAs($tutor)->post($url, ['answers' => $answers])->assertRedirect();
        $this->post(route('student.start', $otherProfile))->assertRedirect();
        $this->get($url)->assertForbidden();
        $this->get($media)->assertForbidden();
        $this->post(route('student.leave'), ['password' => 'password'])->assertRedirect();

        $child->professionals()->updateExistingPivot($owner->professionalProfile->id, ['allow_questionnaires' => false]);
        $this->get($url)->assertNotFound();
        $this->actingAs($owner)->get(route('professional.child-profiles.progress', $child))->assertOk();
        $this->get($result)->assertNotFound();
        $this->get($media)->assertNotFound();
        $this->assertDatabaseCount('questionnaire_responses', 1);
    }

    private function fixture(): array
    {
        $tutor = User::factory()->tutor()->create();
        $owner = User::factory()->professional()->create();
        $child = $tutor->childProfiles()->create(['name' => 'Nombre ficticio', 'age' => 10]);
        $professional = $owner->professionalProfile()->create(['specialty' => 'Apoyo ficticio', 'license_number' => 'TEST-01']);
        $child->professionals()->attach($professional);
        $draft = $professional->questionnaires()->create(['title' => 'Cuestionario ficticio', 'visibility' => 'assigned', 'is_active' => true]);
        $answers = [];
        $types = ['written', 'long_text', 'single_choice', 'multiple_choice', 'dropdown', 'image_choice', 'linear_scale', 'rating', 'date', 'time'];
        foreach ($types as $index => $type) {
            $question = $draft->questions()->create([
                'question_text' => 'Pregunta '.$type, 'question_type' => $type, 'is_required' => true, 'position' => $index + 1,
                'settings' => match ($type) { 'linear_scale' => ['min' => 0, 'max' => 10], 'rating' => ['stars' => 10], default => null },
            ]);
            $optionIds = [];
            if ($question->usesOptions()) {
                foreach (['Primera', 'Segunda'] as $position => $text) $optionIds[] = $question->options()->create(['position' => $position + 1, 'option_text' => $text])->id;
            }
            $answers[$question->id] = match ($type) {
                'multiple_choice' => array_reverse($optionIds),
                'single_choice', 'dropdown', 'image_choice' => $optionIds[0],
                'linear_scale' => 0, 'rating' => 10, 'date' => '2024-02-29', 'time' => '23:59',
                default => 'Texto ficticio',
            };
        }
        $snapshot = app(QuestionnairePublishing::class)->snapshot($draft->load('questions.options'))['content'];
        $version = $draft->versions()->create([
            'number' => 1, 'origin' => 'publication', 'audience' => 'assigned', 'draft_revision' => str_repeat('a', 64),
            'snapshot' => $snapshot, 'image_paths' => [], 'captured_at' => now(), 'published_at' => now(),
        ]);
        $assignment = $draft->assignments()->create(['child_profile_id' => $child->id, 'questionnaire_version_id' => $version->id, 'assigned_at' => now()]);
        return [$tutor, $owner, $child, $draft, $assignment, $answers];
    }
}
