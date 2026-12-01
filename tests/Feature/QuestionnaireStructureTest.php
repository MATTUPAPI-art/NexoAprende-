<?php

namespace Tests\Feature;

use App\Models\Questionnaire;
use App\Models\QuestionnaireQuestion;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;
use Tests\Concerns\CreatesAssignedPublication;

class QuestionnaireStructureTest extends TestCase
{
    use RefreshDatabase;
    use CreatesAssignedPublication;

    public function test_duplicating_all_ten_types_copies_settings_and_option_ids_in_order(): void
    {
        [$owner, $form] = $this->scenario();
        $this->actingAs($owner)->withoutVite();
        $tail = $this->question($form, 'written');
        foreach (QuestionnaireQuestion::TYPES as $type) {
            $source = $this->question($form, $type);
            $settings = match ($type) {
                'linear_scale' => ['min' => 0, 'max' => 10, 'min_label' => 'Inicio'],
                'rating' => ['stars' => 7],
                default => null,
            };
            $source->update(['settings' => $settings, 'is_required' => true]);
            if ($source->usesOptions()) {
                $source->options()->create(['option_text' => 'Primera', 'position' => 1]);
                $source->options()->create(['option_text' => 'Segunda', 'position' => 2]);
            }
            $before = $form->editorStructure()['ids'];
            $response = $this->postJson($this->url('duplicate', $form, $source), $this->preconditions($form, $source))
                ->assertCreated()->assertJsonPath('question.question_type', $type)
                ->assertJsonPath('question.question_text', $source->question_text)
                ->assertJsonPath('question.is_required', true)
                ->assertJsonPath('question.settings', $settings);
            $copyId = $response->json('question.id');
            $this->assertNotSame($source->id, $copyId);
            array_splice($before, array_search($source->id, $before, true) + 1, 0, [$copyId]);
            $response->assertJsonPath('structure.ids', $before)
                ->assertJsonPath('structure.revision', $form->editorStructure()['revision']);
            $copy = $form->questions()->findOrFail($copyId);
            $this->assertSame($source->options()->pluck('option_text')->all(), $copy->options()->pluck('option_text')->all());
            $this->assertSame([], array_intersect($source->options()->pluck('id')->all(), $copy->options()->pluck('id')->all()));
        }
        $this->assertSame($tail->id, $form->editorStructure()['ids'][0]);
        $this->assertSame(range(1, 21), $form->questions()->pluck('position')->all());
        $this->get(route('professional.questionnaires.builder', $form))->assertOk()
            ->assertSee('data-structure-revision="'.$form->editorStructure()['revision'].'"', false);
    }

    public function test_duplicate_images_are_private_independent_and_replay_does_not_create_another_copy(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        [$owner, $form] = $this->scenario();
        $source = $this->question($form, 'image_choice');
        $tail = $this->question($form);
        $originalPath = $this->fixture(1);
        $optionPath = $this->fixture(2);
        $source->update(['image_path' => $originalPath]);
        $option = $source->options()->create(['option_text' => 'Uno', 'image_path' => $optionPath]);
        $payload = $this->preconditions($form, $source);
        $url = $this->url('duplicate', $form, $source);

        $response = $this->actingAs($owner)->postJson($url, $payload)->assertCreated()
            ->assertJsonMissingPath('question.image_path')->assertJsonMissingPath('question.options.0.image_path');
        $copyId = $response->json('question.id');
        $response->assertJsonPath('structure.ids', [$source->id, $copyId, $tail->id]);
        $this->postJson($url, $payload)->assertConflict();
        $copy = $form->questions()->findOrFail($copyId);
        $copiedOption = $copy->options()->sole();
        $copies = [$copy->image_path, $copiedOption->image_path];
        $this->assertNotSame($originalPath, $copies[0]);
        $this->assertNotSame($optionPath, $copies[1]);
        $this->assertNotSame($option->id, $copiedOption->id);
        $this->assertCount(4, Storage::disk('local')->allFiles());
        $this->assertSame(Storage::disk('local')->get($optionPath), Storage::disk('local')->get($copies[1]));
        Storage::disk('public')->assertMissing($copies);

        $this->post(route('professional.questionnaires.questions.image.store', [$form, $copy]), [
            'revision' => $copy->fresh()->editorRevision(),
            'image' => UploadedFile::fake()->image('reemplazo.png'),
        ], ['Accept' => 'application/json'])->assertCreated();
        $copies[] = $copy->fresh()->image_path;
        Storage::disk('local')->assertExists($originalPath)->assertMissing($copies[0]);
        $this->deleteJson($this->url('destroy', $form, $copy), $this->preconditions($form, $copy))
            ->assertOk()->assertJsonPath('structure.ids', [$source->id, $tail->id]);
        Storage::disk('local')->assertMissing($copies);
        Storage::disk('local')->assertExists([$originalPath, $optionPath]);
        $this->assertSame($optionPath, $option->fresh()->image_path);
    }

    public function test_deletion_preserves_a_legacy_image_still_referenced_elsewhere(): void
    {
        Storage::fake('local');
        [$owner, $form] = $this->scenario();
        $source = $this->question($form);
        $other = $this->question($form);
        $shared = $this->fixture(1);
        $source->update(['image_path' => $shared]);
        $other->update(['image_path' => $shared]);
        $this->actingAs($owner)->deleteJson($this->url('destroy', $form, $source), $this->preconditions($form, $source))
            ->assertOk()->assertJsonPath('structure.ids', [$other->id]);
        Storage::disk('local')->assertExists($shared);
        $this->assertSame($shared, $other->fresh()->image_path);
    }

    public function test_partial_duplicate_rolls_back_database_and_cleans_previously_copied_files(): void
    {
        $disk = Storage::fake('local');
        [$owner, $form] = $this->scenario();
        $source = $this->question($form, 'image_choice');
        $paths = [$this->fixture(1), $this->fixture(2)];
        $source->update(['image_path' => $paths[0]]);
        $source->options()->create(['option_text' => 'Uno', 'image_path' => $paths[1]]);
        $revision = $form->editorStructure()['revision'];
        $failing = Mockery::mock(FilesystemAdapter::class);
        $failing->shouldReceive('copy')->once()->with($paths[0], Mockery::type('string'))
            ->andReturnUsing(fn ($from, $to) => $disk->copy($from, $to));
        $failing->shouldReceive('copy')->once()->with($paths[1], Mockery::type('string'))
            ->andReturnUsing(function ($from, $to) use ($disk) {
                $disk->put($to, 'fixture parcial');
                return false;
            });
        $failing->shouldReceive('delete')->twice()->andReturnUsing(fn ($path) => $disk->delete($path));
        Storage::set('local', $failing);
        try {
            $this->actingAs($owner)->postJson($this->url('duplicate', $form, $source), $this->preconditions($form, $source))
                ->assertUnprocessable()->assertJsonValidationErrors('image');
        } finally {
            Storage::set('local', $disk);
        }
        $this->assertSame($revision, $form->editorStructure()['revision']);
        $this->assertDatabaseCount('questionnaire_questions', 1);
        $this->assertDatabaseCount('question_options', 1);
        $this->assertSame($paths, $disk->allFiles());
    }

    public function test_reorder_rejects_invalid_sets_and_stale_revisions_then_persists_valid_order(): void
    {
        [$owner, $form] = $this->scenario();
        [, $other] = $this->scenario();
        $first = $this->question($form);
        $second = $this->question($form);
        $foreign = $this->question($other);
        $metadata = $form->metadataRevision();
        $content = $first->fresh()->editorRevision();
        $original = $form->editorStructure();
        $url = $this->url('reorder', $form);
        $this->actingAs($owner);
        foreach ([[$first->id, $first->id], [$first->id, $foreign->id], [$first->id]] as $invalid) {
            $this->putJson($url, ['structure_revision' => $original['revision'], 'ids' => $invalid])->assertUnprocessable();
            $this->assertSame($original, $form->editorStructure());
        }
        $wanted = [$second->id, $first->id];
        $this->putJson($url, ['structure_revision' => $original['revision'], 'ids' => $wanted])
            ->assertOk()->assertJsonPath('structure.ids', $wanted);
        $this->putJson($url, ['structure_revision' => $original['revision'], 'ids' => $original['ids']])->assertConflict();
        $this->deleteJson($this->url('destroy', $form, $first), [
            'revision' => $content, 'structure_revision' => $original['revision'],
        ])->assertConflict();
        $this->assertSame($wanted, $form->fresh()->editorStructure()['ids']);
        $this->assertSame([1, 2], $form->questions()->pluck('position')->all());
        $this->assertSame($content, $first->fresh()->editorRevision());
        $this->putJson(route('professional.questionnaires.update', $form), [
            'revision' => $metadata, 'title' => 'Encabezado independiente', 'is_active' => true,
        ])->assertOk();
        $this->assertSame($wanted, $form->editorStructure()['ids']);
    }

    public function test_reorder_rolls_back_when_an_update_fails_midway(): void
    {
        [$owner, $form] = $this->scenario();
        $first = $this->question($form);
        $second = $this->question($form);
        $third = $this->question($form);
        $before = $form->editorStructure();
        $writes = 0;

        DB::listen(function (QueryExecuted $query) use (&$writes): void {
            if (str_starts_with($query->sql, 'update "questionnaire_questions"') && ++$writes === 2) {
                throw new \RuntimeException('Fallo ficticio a mitad del reordenamiento.');
            }
        });

        $this->withoutExceptionHandling()->actingAs($owner);
        try {
            $this->putJson($this->url('reorder', $form), [
                'structure_revision' => $before['revision'],
                'ids' => [$third->id, $first->id, $second->id],
            ]);
            $this->fail('El fallo simulado no ocurrió.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Fallo ficticio a mitad del reordenamiento.', $exception->getMessage());
        }
        $this->assertSame(2, $writes);
        $this->assertSame($before, $form->editorStructure());
        $this->assertSame([1, 2, 3], $form->questions()->pluck('position')->all());
    }

    public function test_stale_question_cannot_be_duplicated_or_deleted_and_assigned_questionnaire_is_locked(): void
    {
        [$owner, $form] = $this->scenario();
        [$other] = $this->scenario();
        $source = $this->question($form);
        $payload = $this->preconditions($form, $source);
        $duplicate = $this->url('duplicate', $form, $source);
        $delete = $this->url('destroy', $form, $source);
        $reorder = $this->url('reorder', $form);
        $order = ['structure_revision' => $payload['structure_revision'], 'ids' => [$source->id]];
        $this->postJson($duplicate, $payload)->assertUnauthorized();
        $this->actingAs($other)->postJson($duplicate, $payload)->assertNotFound();
        $this->deleteJson($delete, $payload)->assertNotFound();
        $this->putJson($reorder, $order)->assertNotFound();
        $tutor = User::factory()->tutor()->create();
        $this->actingAs($tutor)->postJson($duplicate, $payload)->assertForbidden();
        $this->putJson($reorder, $order)->assertForbidden();
        $source->update(['question_text' => 'Edición de otra pestaña']);
        $this->actingAs($owner)->postJson($duplicate, $payload)->assertConflict();
        $this->deleteJson($delete, $payload)->assertConflict();
        $child = $tutor->childProfiles()->create(['name' => 'Perfil ficticio', 'age' => 10]);
        $child->professionals()->attach($form->professional_profile_id);
        $this->createAssignedPublication($form);
        $this->post(route('professional.questionnaires.assignments.store', $form), [
            'child_profile_id' => $child->id,
            'publication_revision' => $form->publicationRevision($form->latestPublication()),
        ])->assertSessionHasNoErrors();
        $fresh = $this->preconditions($form, $source);
        $this->postJson($duplicate, $fresh)->assertUnprocessable()->assertJsonValidationErrors('questionnaire');
        $this->deleteJson($delete, $fresh)->assertUnprocessable()->assertJsonValidationErrors('questionnaire');
        $this->putJson($reorder, $order)->assertUnprocessable()->assertJsonValidationErrors('questionnaire');
        $this->assertSame([$source->id], $form->editorStructure()['ids']);
        $this->assertSame('Edición de otra pestaña', $source->fresh()->question_text);
    }

    private function scenario(): array
    {
        $owner = User::factory()->professional()->create();
        $profile = $owner->professionalProfile()->create([
            'specialty' => 'Apoyo educativo', 'license_number' => 'FICTICIO-'.$owner->id,
        ]);
        return [$owner, $profile->questionnaires()->create(['title' => 'Cuestionario ficticio', 'is_active' => true])];
    }

    private function question(Questionnaire $form, string $type = 'written'): QuestionnaireQuestion
    {
        return $form->questions()->create([
            'question_text' => 'Pregunta ficticia '.$type, 'question_type' => $type, 'is_required' => false,
            'position' => $form->questions()->count() + 1,
        ]);
    }

    private function fixture(int $n): string
    {
        $path = 'questionnaires/images/00000000-0000-4000-8000-'.str_pad((string) $n, 12, '0', STR_PAD_LEFT).'.webp';
        Storage::disk('local')->put($path, 'imagen ficticia '.$n);
        return $path;
    }

    private function preconditions(Questionnaire $form, QuestionnaireQuestion $question): array
    {
        return ['revision' => $question->fresh()->editorRevision(), 'structure_revision' => $form->editorStructure()['revision']];
    }

    private function url(string $action, Questionnaire $form, ?QuestionnaireQuestion $question = null): string
    {
        return route('professional.questionnaires.questions.'.$action, $question ? [$form, $question] : [$form]);
    }
}
