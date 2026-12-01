<?php

namespace Tests\Feature;

use App\Models\Questionnaire;
use App\Models\QuestionnaireQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Tests\Concerns\CreatesAssignedPublication;

class QuestionnaireBuilderTest extends TestCase
{
    use RefreshDatabase;
    use CreatesAssignedPublication;

    public function test_builder_access_and_rendering_for_each_role(): void
    {
        $this->withoutVite();
        [$owner, $questionnaire] = $this->scenario();
        [$other] = $this->scenario();
        $question = $this->question($questionnaire);
        $url = $this->url('builder', $questionnaire);

        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->professional()->unverified()->create())
            ->get($url)->assertRedirect(route('verification.notice'));
        $this->actingAs(User::factory()->tutor()->create())->get($url)->assertForbidden();
        $this->actingAs($other)->get($url)->assertNotFound();

        $this->actingAs($owner)->get($url)
            ->assertOk()
            ->assertViewIs('questionnaires.builder')
            ->assertSee('Gestionar asignaciones')
            ->assertSee($question->question_text)
            ->assertSee('data-revision="'.$question->editorRevision().'"', false);
    }

    public function test_legacy_form_cannot_overwrite_modern_questions_or_replace_option_ids(): void
    {
        Storage::fake('local');
        [$owner, $questionnaire] = $this->scenario();
        $question = $this->question($questionnaire, 'image_choice');
        $scale = $this->question($questionnaire, 'linear_scale');
        $scale->update(['settings' => ['min' => 0, 'max' => 10]]);
        $path = 'questionnaires/images/00000000-0000-4000-8000-000000000001.webp';
        Storage::disk('local')->put($path, 'fictitious image');
        $first = $question->options()->create(['option_text' => 'Sol', 'position' => 1, 'image_path' => $path]);
        $second = $question->options()->create(['option_text' => 'Luna', 'position' => 2]);

        $this->actingAs($owner)->get($this->url('edit', $questionnaire))
            ->assertOk()
            ->assertSee($this->url('builder', $questionnaire))
            ->assertDontSee('name="question_type"', false);

        foreach ([$question, $scale] as $item) {
            $this->put($this->url('questions.update', $questionnaire, $item), [
                'question_text' => 'Formulario anterior',
                'question_type' => 'written',
            ])->assertSessionHasErrors('revision');
            $this->delete($this->url('questions.destroy', $questionnaire, $item))
                ->assertSessionHasErrors('revision');
        }

        $this->putJson($this->url('questions.update', $questionnaire, $question), [
            'question_text' => 'Opciones incompletas',
            'question_type' => 'image_choice',
            'revision' => $question->editorRevision(),
            'options' => ['Texto nuevo', 'Texto alternativo'],
        ])->assertUnprocessable()->assertJsonValidationErrors('option_ids');

        $this->assertSame('image_choice', $question->fresh()->question_type);
        $this->assertSame([$first->id, $second->id], $question->options()->pluck('id')->all());
        $this->assertSame($path, $first->fresh()->image_path);
        $this->assertSame(['min' => 0, 'max' => 10], $scale->fresh()->settings);
        Storage::disk('local')->assertExists($path);
    }

    public function test_assignment_locks_content_assets_and_metadata_until_last_pending_assignment_is_removed(): void
    {
        $this->withoutVite();
        Storage::fake('local');
        [$owner, $questionnaire] = $this->scenario();
        $question = $this->question($questionnaire, 'image_choice');
        $path = 'questionnaires/images/00000000-0000-4000-8000-000000000002.webp';
        Storage::disk('local')->put($path, 'fictitious image');
        $question->update(['image_path' => $path]);
        $option = $question->options()->create(['option_text' => 'Sol', 'image_path' => $path]);
        $tutor = User::factory()->tutor()->create();
        $child = $tutor->childProfiles()->create(['name' => 'Perfil ficticio', 'age' => 10]);
        $child->professionals()->attach($questionnaire->professional_profile_id);
        $revisionBeforeAssignment = $question->fresh()->editorRevision();
        $this->createAssignedPublication($questionnaire);

        $this->actingAs($owner)->post($this->url('assignments.store', $questionnaire), [
            'child_profile_id' => $child->id,
            'publication_revision' => $questionnaire->publicationRevision($questionnaire->latestPublication()),
        ])->assertSessionHasNoErrors();
        $assignment = $questionnaire->assignments()->sole();
        $this->get($this->url('builder', $questionnaire))
            ->assertOk()->assertSee('data-content-locked="true"', false);
        $this->get($this->url('edit', $questionnaire))
            ->assertOk()->assertSee('metadata-lock');

        $payload = ['question_text' => 'Cambio', 'question_type' => 'rating', 'settings' => ['stars' => 7]];
        $this->postJson($this->url('questions.store', $questionnaire), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('questionnaire');
        $this->putJson($this->url('questions.update', $questionnaire, $question), [
            ...$payload, 'revision' => $revisionBeforeAssignment,
        ])->assertUnprocessable()->assertJsonValidationErrors('questionnaire');
        $this->deleteJson($this->url('questions.destroy', $questionnaire, $question))
            ->assertUnprocessable()->assertJsonValidationErrors('questionnaire');
        $this->putJson($this->url('update', $questionnaire), ['title' => 'Cambio de título'])
            ->assertUnprocessable()->assertJsonValidationErrors('questionnaire');
        $this->deleteJson($this->url('destroy', $questionnaire))
            ->assertUnprocessable()->assertJsonValidationErrors('questionnaire');

        foreach ([
            $this->url('questions.image.store', $questionnaire, $question),
            $this->url('questions.options.image.store', $questionnaire, $question, $option),
        ] as $imageUrl) {
            $this->post($imageUrl, [
                'image' => UploadedFile::fake()->image('sustituto.png'),
                'revision' => $revisionBeforeAssignment,
            ], [
                'Accept' => 'application/json',
            ])->assertUnprocessable()->assertJsonValidationErrors('questionnaire');
            $this->deleteJson($imageUrl, ['revision' => $revisionBeforeAssignment])
                ->assertUnprocessable()->assertJsonValidationErrors('questionnaire');
            $this->get($imageUrl)->assertOk();
        }

        $this->assertSame($path, $option->fresh()->image_path);
        $this->assertSame($path, $question->fresh()->image_path);
        $this->assertSame([$path], Storage::disk('local')->allFiles());

        $this->delete($this->url('assignments.destroy', $questionnaire, $assignment))
            ->assertSessionHasNoErrors();
        $this->postJson($this->url('questions.store', $questionnaire), $payload)->assertCreated();
    }

    public function test_replaying_unacknowledged_save_returns_original_option_ids_and_stale_edit_cannot_overwrite(): void
    {
        [$owner, $questionnaire] = $this->scenario();
        $question = $this->question($questionnaire, 'single_choice');
        $first = $question->options()->create(['option_text' => 'Sol', 'position' => 1]);
        $second = $question->options()->create(['option_text' => 'Luna', 'position' => 2]);
        $url = $this->url('questions.update', $questionnaire, $question);
        $payload = [
            'revision' => $question->editorRevision(),
            'question_text' => 'Escoge un objeto',
            'question_type' => 'single_choice',
            'options' => ['Sol', 'Luna', 'Estrella'],
            'option_ids' => [$first->id, $second->id, null],
        ];

        $firstResponse = $this->actingAs($owner)->putJson($url, $payload)->assertOk();
        $newId = $firstResponse->json('question.options.2.id');
        $this->assertIsInt($newId);
        $this->putJson($url, $payload)->assertConflict();
        $this->putJson($url, [...$payload, 'reconcile' => true])->assertOk()
            ->assertJsonPath('question.options.2.id', $newId)
            ->assertJsonPath('revision', $firstResponse->json('revision'));
        $this->putJson($url, [...$payload, 'reconcile' => true, 'question_text' => 'Edición de otra pestaña'])
            ->assertConflict();
        $this->deleteJson($this->url('questions.destroy', $questionnaire, $question), [
            'revision' => $payload['revision'],
        ])->assertConflict();

        $this->assertSame('Escoge un objeto', $question->fresh()->question_text);
        $this->assertSame([$first->id, $second->id, $newId], $question->options()->pluck('id')->all());
    }

    public function test_all_ten_types_save_and_render_after_a_new_request(): void
    {
        $this->withoutVite();
        [$owner, $questionnaire] = $this->scenario();
        $this->actingAs($owner);

        foreach (QuestionnaireQuestion::TYPES as $type) {
            $question = $this->question($questionnaire);
            $payload = [
                'revision' => $question->editorRevision(),
                'question_text' => 'Edición '.$type,
                'question_type' => $type,
                'is_required' => true,
                'options' => ['Alfa', 'Beta'],
                'option_ids' => [null, null],
                'settings' => match ($type) {
                    'linear_scale' => ['min' => 0, 'max' => 10],
                    'rating' => ['stars' => 10],
                    default => null,
                },
            ];
            $saved = $this->putJson($this->url('questions.update', $questionnaire, $question), $payload)
                ->assertOk()->assertJsonPath('question.question_type', $type)
                ->assertJsonPath('question.is_required', true);
            if ($type === 'linear_scale' || $type === 'rating') {
                foreach ($payload['settings'] as $key => $value) {
                    $saved->assertJsonPath('question.settings.'.$key, $value);
                }
            }
            $fresh = $question->fresh();
            $this->assertSame($fresh->editorRevision(), $saved->json('revision'));
            $this->get($this->url('builder', $questionnaire))->assertOk()
                ->assertSee($fresh->question_text)
                ->assertSee('data-question-type="'.$type.'"', false)
                ->assertSee('data-revision="'.$fresh->editorRevision().'"', false);

            if ($type === 'rating') {
                $this->putJson($this->url('questions.update', $questionnaire, $fresh), [
                    ...$payload,
                    'revision' => $fresh->editorRevision(),
                    'settings' => ['stars' => 3],
                ])->assertOk()->assertJsonPath('question.settings.stars', 3);
                $this->assertSame(3, $fresh->fresh()->settings['stars']);
            }
        }
    }

    private function scenario(): array
    {
        $owner = User::factory()->professional()->create();
        $profile = $owner->professionalProfile()->create([
            'specialty' => 'Apoyo educativo',
            'license_number' => 'FICTICIO-'.$owner->id,
        ]);

        return [$owner, $profile->questionnaires()->create(['title' => 'Cuestionario ficticio', 'is_active' => true])];
    }

    private function question(Questionnaire $questionnaire, string $type = 'written'): QuestionnaireQuestion
    {
        return $questionnaire->questions()->create([
            'question_text' => 'Pregunta ficticia',
            'question_type' => $type,
            'is_required' => false,
        ]);
    }

    private function url(string $suffix, mixed ...$parameters): string
    {
        return route('professional.questionnaires.'.$suffix, $parameters);
    }
}
