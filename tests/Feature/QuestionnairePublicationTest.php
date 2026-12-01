<?php

namespace Tests\Feature;

use App\Models\Questionnaire;
use App\Models\QuestionnaireQuestion;
use App\Models\QuestionnaireVersion;
use App\Models\User;
use App\Services\QuestionnairePublishing;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\QueryException;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class QuestionnairePublicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_preview_represents_all_ten_types_without_a_submission_form_or_records(): void
    {
        $this->withoutVite();
        Storage::fake('local');
        [$owner, $draft] = $this->scenario();
        foreach (QuestionnaireQuestion::TYPES as $type) {
            $question = $this->question($draft, $type);
            if ($question->usesOptions()) {
                foreach (['Uno', 'Dos'] as $position => $option) {
                    $question->options()->create(['option_text' => $option, 'position' => $position + 1]);
                }
            }
        }
        $first = $draft->questions()->first();
        $path = $this->image(1);
        $first->update(['image_path' => $path]);
        $url = $this->url('preview', $draft);
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->professional()->unverified()->create())->get($url)
            ->assertRedirect(route('verification.notice'));
        $this->actingAs(User::factory()->tutor()->create())->get($url)->assertForbidden();
        [$other] = $this->scenario();
        $this->actingAs($other)->get($url)->assertNotFound();
        $html = $this->actingAs($owner)->get($url)->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('Modo de prueba')->assertSee('Indicaciones ficticias')
            ->assertSee('Obligatoria')->assertSee('Reiniciar respuestas de prueba')
            ->assertDontSee('<form', false)->assertDontSee($path);
        foreach (QuestionnaireQuestion::TYPES as $type) {
            $html->assertSee('data-type="'.$type.'" data-required="true"', false);
        }
        $image = route('professional.questionnaires.questions.image.show', [
            $draft, $first, 'preview_media' => hash('sha256', $path),
        ]);
        $html->assertSee($image);
        $this->get($image)->assertOk();
        $first->update(['image_path' => $this->image(2)]);
        $this->get($image)->assertConflict();
        $this->post($url, ['answer' => 'texto ficticio'])->assertStatus(405);
        $this->assertDatabaseCount('questionnaire_assignments', 0);
        $this->assertDatabaseCount('questionnaire_versions', 0);
        $this->assertDatabaseCount('activity_results', 0);
        $this->assertDatabaseCount('questionnaire_responses', 0);
    }

    public function test_publication_is_idempotent_and_preserves_history_and_independent_images(): void
    {
        $this->withoutVite();
        Storage::fake('local');
        [$owner, $draft] = $this->scenario();
        $question = $this->question($draft);
        $source = $this->image(1);
        $question->update(['image_path' => $source]);
        $choice = $this->question($draft, 'single_choice');
        $optionSource = $this->image(2);
        $option = $choice->options()->create(['option_text' => 'Opción ficticia A', 'position' => 1, 'image_path' => $optionSource]);
        $choice->options()->create(['option_text' => 'Opción ficticia B', 'position' => 2]);
        $request = $this->publication($draft);
        $url = $this->url('versions.store', $draft);
        $this->actingAs($owner)->postJson($url, $request)->assertCreated()->assertJsonPath('number', 1);
        $this->postJson($url, $request)->assertOk()->assertJsonPath('number', 1);
        $version = $draft->versions()->sole();
        $key = 'q-'.$question->id;
        $historical = $version->image_paths[$key];
        $this->assertNotSame($source, $historical);
        $optionKey = 'o-'.$option->id;
        $historicalOption = $version->image_paths[$optionKey];
        $this->assertNotSame($optionSource, $historicalOption);
        $this->assertSame($owner->id, $version->published_by);

        $this->deleteJson(route('professional.questionnaires.questions.image.destroy', [$draft, $question]), [
            'revision' => $question->fresh()->editorRevision(),
        ])->assertOk();
        Storage::disk('local')->assertMissing($source);
        Storage::disk('local')->assertExists($historical);
        $this->deleteJson(route('professional.questionnaires.questions.options.image.destroy', [$draft, $choice, $option]), [
            'revision' => $choice->fresh()->editorRevision(),
        ])->assertOk();
        Storage::disk('local')->assertMissing($optionSource);
        Storage::disk('local')->assertExists($historicalOption);
        $question->update(['question_text' => 'Pregunta posterior']);
        $this->postJson($url, $request)->assertConflict();
        $this->postJson($url, $this->publication($draft))->assertCreated()->assertJsonPath('number', 2);
        $this->assertCount(2, $draft->versions()->get());
        $this->assertSame('Pregunta ficticia', $version->fresh()->snapshot['questions'][0]['text']);
        $view = $this->url('versions.show', $draft, $version->id);
        $image = $this->url('versions.image', $draft, $version->id, $key);
        $this->get($view)->assertOk()->assertSee('Pregunta ficticia')->assertDontSee('Pregunta posterior')
            ->assertDontSee($historical);
        $this->get($image)->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->get($this->url('versions.image', $draft, $version->id, $optionKey))->assertOk();
        $this->get($this->url('versions.index', $draft))->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('Versión 1')->assertSee('Versión 2');
        $this->get(route('professional.questionnaires.index'))->assertOk()->assertSee('Historial de versiones')
            ->assertDontSee('Eliminar cuestionario');
        $this->get($this->url('edit', $draft))->assertOk()->assertSee('Historial protegido')
            ->assertDontSee('Eliminar cuestionario');
        $this->delete(route('professional.questionnaires.destroy', $draft))->assertSessionHasErrors('questionnaire');
        $this->assertModelExists($version);

        [$other, $otherDraft] = $this->scenario();
        $this->actingAs($other)->get($view)->assertNotFound();
        $this->get($image)->assertNotFound();
        $this->get($this->url('versions.show', $otherDraft, $version->id))->assertNotFound();
        $this->postJson($url, $request)->assertNotFound();
    }

    public function test_publication_validates_draft_and_restricts_public_audience(): void
    {
        [$owner, $draft] = $this->scenario();
        $url = $this->url('versions.store', $draft);
        $this->actingAs($owner)->postJson($url, $this->publication($draft))
            ->assertUnprocessable()->assertJsonValidationErrors('draft');
        $question = $this->question($draft, 'image_choice');
        foreach (['Uno', 'Dos'] as $option) $question->options()->create(['option_text' => $option]);
        $this->postJson($url, $this->publication($draft))->assertUnprocessable()->assertJsonValidationErrors('draft');
        $question->delete();
        $this->question($draft);
        $draft->update(['visibility' => 'public']);
        $this->postJson($url, $this->publication($draft))->assertUnprocessable()->assertJsonValidationErrors('audience');
        $this->assertDatabaseCount('questionnaire_versions', 0);
    }

    public function test_new_assignments_pin_current_assigned_version_and_archive_preserves_them(): void
    {
        [$owner, $draft] = $this->scenario();
        $this->question($draft);
        $tutor = User::factory()->tutor()->create();
        $first = $tutor->childProfiles()->create(['name' => 'Perfil ficticio A', 'age' => 10]);
        $second = $tutor->childProfiles()->create(['name' => 'Perfil ficticio B', 'age' => 10]);
        foreach ([$first, $second] as $profile) $profile->professionals()->attach($draft->professional_profile_id);
        $this->actingAs($owner);
        $assign = $this->url('assignments.store', $draft);
        $this->post($assign, ['child_profile_id' => $first->id])->assertSessionHasErrors('child_profile_id');
        $this->postJson($this->url('versions.store', $draft), $this->publication($draft))->assertCreated();
        $this->post($assign, ['child_profile_id' => $first->id])->assertSessionHasErrors('child_profile_id');
        $draft->update(['visibility' => 'assigned']);
        $this->postJson($this->url('versions.store', $draft), $this->publication($draft))->assertCreated();
        $version = $draft->latestPublication();
        $this->post($assign, [
            'child_profile_id' => $first->id, 'publication_revision' => $draft->publicationRevision($version),
        ])->assertSessionHasNoErrors();
        $assignment = $draft->assignments()->sole();
        $this->assertTrue($version->is($assignment->version));
        $archival = $this->publication($draft);
        $this->postJson($this->url('archive', $draft), ['lifecycle' => $archival['lifecycle']])
            ->assertOk()->assertJsonPath('archived', true);
        $this->post($assign, ['child_profile_id' => $second->id])->assertSessionHasErrors('child_profile_id');
        $this->postJson($this->url('versions.store', $draft), $archival)->assertConflict();
        $this->assertSame($version->id, $assignment->fresh()->questionnaire_version_id);
        $this->assertModelExists($version);
    }

    public function test_legacy_transition_is_explicit_idempotent_and_does_not_invent_a_publication_date(): void
    {
        [$owner, $draft] = $this->scenario();
        $this->question($draft);
        $child = User::factory()->tutor()->create()->childProfiles()->create(['name' => 'Perfil ficticio', 'age' => 10]);
        $assignment = $draft->assignments()->create([
            'child_profile_id' => $child->id, 'assigned_at' => '2026-01-10 11:00:00', 'completed_at' => '2026-01-11 11:00:00',
        ]);
        $service = app(QuestionnairePublishing::class);
        $expected = $service->fingerprint($draft->fresh()->load('questions.options'));
        $this->artisan('questionnaires:transition', ['questionnaire' => $draft->id])->assertExitCode(0);
        $this->assertNull($assignment->fresh()->questionnaire_version_id);
        $this->assertDatabaseCount('questionnaire_versions', 0);
        $this->artisan('questionnaires:transition', ['questionnaire' => (string) $draft->id, '--apply' => true])
            ->assertExitCode(1);
        $this->artisan('questionnaires:transition', [
            'questionnaire' => (string) $draft->id, '--apply' => true, '--expected' => str_repeat('0', 64),
        ])->assertExitCode(1);
        $this->assertNull($assignment->fresh()->questionnaire_version_id);
        $this->artisan('questionnaires:transition', [
            'questionnaire' => (string) $draft->id, '--apply' => true, '--expected' => $expected,
        ])->assertExitCode(0);
        $this->assertSame(0, $service->transitionLegacyAssignments($draft, $expected));
        $version = $assignment->fresh()->version;
        $this->assertSame(QuestionnaireVersion::LEGACY_ASSIGNMENT, $version->origin);
        $this->assertNull($version->published_at);
        $this->assertNull($draft->latestPublication());
        $this->assertSame('2026-01-10 11:00:00', $assignment->fresh()->assigned_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-01-11 11:00:00', $assignment->fresh()->completed_at->format('Y-m-d H:i:s'));
        $this->actingAs($owner)->putJson(route('professional.questionnaires.update', $draft), [
            'revision' => $draft->metadataRevision(), 'title' => 'Bloqueado', 'is_active' => true,
        ])->assertUnprocessable()->assertJsonValidationErrors('questionnaire');
    }

    public function test_publication_storage_and_transaction_failures_remove_only_new_copies(): void
    {
        $disk = Storage::fake('local');
        [$owner, $draft] = $this->scenario();
        $paths = [$this->image(1), $this->image(2)];
        foreach ($paths as $path) $this->question($draft)->update(['image_path' => $path]);
        $url = $this->url('versions.store', $draft);
        $request = $this->publication($draft);
        $failing = Mockery::mock(FilesystemAdapter::class);
        $failing->shouldReceive('copy')->once()->with($paths[0], Mockery::type('string'))
            ->andReturnUsing(fn ($from, $to) => $disk->copy($from, $to));
        $failing->shouldReceive('copy')->once()->with($paths[1], Mockery::type('string'))
            ->andReturn(false);
        $failing->shouldReceive('delete')->twice()->andReturnUsing(fn ($path) => $disk->delete($path));
        Storage::set('local', $failing);
        try {
            $this->actingAs($owner)->postJson($url, $request)->assertUnprocessable()->assertJsonValidationErrors('image');
        } finally {
            Storage::set('local', $disk);
        }
        $this->assertSame($paths, $disk->allFiles());
        $this->assertDatabaseCount('questionnaire_versions', 0);

        DB::listen(function (QueryExecuted $query): void {
            if (str_starts_with($query->sql, 'insert into "questionnaire_versions"')) {
                throw new \RuntimeException('Fallo ficticio tras insertar.');
            }
        });
        $this->withoutExceptionHandling();
        try {
            $this->postJson($url, $request);
            $this->fail('La inserción no falló.');
        } catch (\RuntimeException $failure) {
            $this->assertSame('Fallo ficticio tras insertar.', $failure->getMessage());
        }
        $this->assertDatabaseCount('questionnaire_versions', 0);
        $this->assertSame($paths, $disk->allFiles());
    }

    public function test_version_model_disallows_mutations(): void
    {
        [$owner, $draft] = $this->scenario();
        $this->question($draft);
        $this->actingAs($owner)->postJson($this->url('versions.store', $draft), $this->publication($draft))->assertCreated();
        $version = $draft->versions()->sole();
        try {
            $version->update(['snapshot' => []]);
            $this->fail('La versión se modificó.');
        } catch (\LogicException) {
            $this->assertNotEmpty($version->fresh()->snapshot['questions']);
        }
        $this->expectException(\LogicException::class);
        $version->delete();
    }

    public function test_assignment_cannot_reference_another_questionnaires_version(): void
    {
        [$owner, $first] = $this->scenario();
        [, $second] = $this->scenario();
        $this->question($first);
        $this->actingAs($owner)->postJson($this->url('versions.store', $first), $this->publication($first))->assertCreated();
        $child = User::factory()->tutor()->create()->childProfiles()->create(['name' => 'Perfil ficticio', 'age' => 10]);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('FOREIGN KEY constraint failed');
        $second->assignments()->create([
            'child_profile_id' => $child->id,
            'questionnaire_version_id' => $first->latestPublication()->id,
            'assigned_at' => now(),
        ]);
    }

    private function scenario(): array
    {
        $owner = User::factory()->professional()->create();
        $profile = $owner->professionalProfile()->create([
            'specialty' => 'Apoyo educativo', 'license_number' => 'LUM-'.$owner->id,
        ]);
        return [$owner, $profile->questionnaires()->create([
            'title' => 'Cuestionario ficticio', 'instructions' => 'Indicaciones ficticias', 'is_active' => true,
        ])];
    }

    private function question(Questionnaire $draft, string $type = 'written'): QuestionnaireQuestion
    {
        return $draft->questions()->create([
            'question_text' => 'Pregunta ficticia', 'question_type' => $type,
            'is_required' => true, 'position' => $draft->questions()->count() + 1,
        ]);
    }

    private function image(int $id): string
    {
        $path = 'questionnaires/images/00000000-0000-4000-8000-'.str_pad((string) $id, 12, '0', STR_PAD_LEFT).'.webp';
        Storage::disk('local')->put($path, 'fixture');
        return $path;
    }

    private function publication(Questionnaire $draft): array
    {
        $draft = $draft->fresh()->load('questions.options');
        return ['manifest' => $draft->draftManifest(), 'lifecycle' => $draft->publicationRevision($draft->latestPublication())];
    }

    private function url(string $route, Questionnaire $draft, mixed ...$parameters): string
    {
        return route('professional.questionnaires.'.$route, [$draft, ...$parameters]);
    }
}
