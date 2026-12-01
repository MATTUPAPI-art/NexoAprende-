<?php

namespace Tests\Feature;

use App\Models\QuestionnaireQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use App\Services\QuestionnaireImageService;

class QuestionnaireImageControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_professional_can_upload_question_image(): void
    {
        [$professional, $questionnaire, $question] =
            $this->createScenario();

        $this->actingAs($professional)
            ->postJson(
                $this->imageRoute('store', $questionnaire, $question),
                [
                    'image' => UploadedFile::fake()
                        ->image('question.jpg', 1920, 1080),
                    'revision' => $question->fresh()->editorRevision(),
                ]
            )
            ->assertCreated()
            ->assertJsonStructure([
                'message',
                'image_url',
                'revision',
            ]);

        $path = $question->fresh()->image_path;

        $this->assertNotNull($path);
        $this->assertStringEndsWith('.webp', $path);

        Storage::disk('local')->assertExists($path);

        $information = getimagesizefromstring(
            Storage::disk('local')->get($path)
        );

        $this->assertSame(IMAGETYPE_WEBP, $information[2]);
        $this->assertSame(1280, $information[0]);
        $this->assertSame(720, $information[1]);
    }

    public function test_professional_can_view_own_question_image(): void
    {
        [$professional, $questionnaire, $question] =
            $this->createScenario();

        $this->uploadImage($professional, $questionnaire, $question);

        $response = $this->actingAs($professional)
            ->get(
                $this->imageRoute('show', $questionnaire, $question)
            )
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->assertStringContainsString(
            'no-store',
            $response->headers->get('Cache-Control')
        );

        $this->assertSame(
            Storage::disk('local')->get(
                $question->fresh()->image_path
            ),
            $response->streamedContent()
        );
    }

    public function test_professional_can_replace_question_image(): void
    {
        [$professional, $questionnaire, $question] =
            $this->createScenario();

        $this->uploadImage($professional, $questionnaire, $question);

        $oldPath = $question->fresh()->image_path;

        $this->actingAs($professional)
            ->postJson(
                $this->imageRoute('store', $questionnaire, $question),
                [
                    'image' => UploadedFile::fake()
                        ->image('replacement.png', 800, 600),
                    'revision' => $question->fresh()->editorRevision(),
                ]
            )
            ->assertCreated();

        $newPath = $question->fresh()->image_path;

        $this->assertNotSame($oldPath, $newPath);

        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($newPath);
    }

    public function test_professional_can_remove_question_image(): void
    {
        [$professional, $questionnaire, $question] =
            $this->createScenario();

        $this->uploadImage($professional, $questionnaire, $question);

        $oldPath = $question->fresh()->image_path;

        $this->actingAs($professional)
            ->deleteJson(
                $this->imageRoute('destroy', $questionnaire, $question),
                ['revision' => $question->fresh()->editorRevision()],
            )
            ->assertOk()
            ->assertJsonPath('image_url', null);

        $this->assertNull(
            $question->fresh()->image_path
        );

        Storage::disk('local')->assertMissing($oldPath);
    }

    public function test_other_professional_cannot_access_question_image(): void
    {
        [$professional, $questionnaire, $question] =
            $this->createScenario();

        $this->uploadImage($professional, $questionnaire, $question);

        $originalPath = $question->fresh()->image_path;

        [$otherProfessional] = $this->createScenario(
            'other-image@example.com',
            'IMAGE-OTHER-002'
        );

        $this->actingAs($otherProfessional)
            ->getJson(
                $this->imageRoute('show', $questionnaire, $question)
            )
            ->assertNotFound();

        $this->actingAs($otherProfessional)
            ->postJson(
                $this->imageRoute('store', $questionnaire, $question),
                [
                    'image' => UploadedFile::fake()
                        ->image('unauthorized.jpg'),
                ]
            )
            ->assertNotFound();

        $this->actingAs($otherProfessional)
            ->deleteJson(
                $this->imageRoute('destroy', $questionnaire, $question)
            )
            ->assertNotFound();

        $this->assertSame(
            $originalPath,
            $question->fresh()->image_path
        );

        Storage::disk('local')->assertExists($originalPath);
    }

    public function test_tutor_cannot_manage_question_image(): void
    {
        [, $questionnaire, $question] =
            $this->createScenario();

        $tutor = User::factory()->tutor()->create();

        $this->actingAs($tutor)
            ->postJson(
                $this->imageRoute('store', $questionnaire, $question),
                [
                    'image' => UploadedFile::fake()
                        ->image('unauthorized.jpg'),
                ]
            )
            ->assertForbidden();

        $this->actingAs($tutor)
            ->getJson(
                $this->imageRoute('show', $questionnaire, $question)
            )
            ->assertForbidden();

        $this->actingAs($tutor)
            ->deleteJson(
                $this->imageRoute('destroy', $questionnaire, $question)
            )
            ->assertForbidden();
    }

    public function test_guest_cannot_access_question_image(): void
    {
        [, $questionnaire, $question] =
            $this->createScenario();

        $this->getJson(
            $this->imageRoute('show', $questionnaire, $question)
        )->assertUnauthorized();

        $this->postJson(
            $this->imageRoute('store', $questionnaire, $question),
            [
                'image' => UploadedFile::fake()
                    ->image('guest.jpg'),
            ]
        )->assertUnauthorized();

        $this->deleteJson(
            $this->imageRoute('destroy', $questionnaire, $question)
        )->assertUnauthorized();
    }

    public function test_invalid_image_upload_is_rejected(): void
    {
        [$professional, $questionnaire, $question] =
            $this->createScenario();

        $this->actingAs($professional)
            ->postJson(
                $this->imageRoute('store', $questionnaire, $question),
                [
                    'image' => UploadedFile::fake()
                        ->createWithContent(
                            'invalid.jpg',
                            'Not a valid image.'
                        ),
                    'revision' => $question->fresh()->editorRevision(),
                ]
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('image');

        $this->assertNull(
            $question->fresh()->image_path
        );

        $this->assertSame(
            [],
            Storage::disk('local')->allFiles()
        );
    }

    public function test_missing_question_image_returns_not_found(): void
    {
        [$professional, $questionnaire, $question] =
            $this->createScenario();

        $this->actingAs($professional)
            ->getJson(
                $this->imageRoute('show', $questionnaire, $question)
            )
            ->assertNotFound();
    }

    public function test_question_cannot_be_accessed_through_wrong_questionnaire(): void
    {
        [$professional, $questionnaire, $question] =
            $this->createScenario();

        $otherQuestionnaire = $professional
            ->professionalProfile
            ->questionnaires()
            ->create([
                'title' => 'Segundo cuestionario',
                'is_active' => true,
            ]);

        $this->actingAs($professional)
            ->postJson(
                $this->imageRoute(
                    'store',
                    $otherQuestionnaire,
                    $question
                ),
                [
                    'image' => UploadedFile::fake()
                        ->image('incorrect.jpg'),
                ]
            )
            ->assertNotFound();

        $this->assertNull(
            $question->fresh()->image_path
        );
    }
    public function test_deleting_question_removes_its_images(): void
    {
        [$professional, $questionnaire, $question] =
            $this->createScenario();

        $this->uploadImage(
            $professional,
            $questionnaire,
            $question
        );

        $questionPath = $question->fresh()->image_path;

        $optionPath = app(QuestionnaireImageService::class)
            ->store(
                UploadedFile::fake()->image('option.jpg')
            );

        $option = $question->options()->create([
            'option_text' => 'Opción de prueba',
            'position' => 1,
            'image_path' => $optionPath,
        ]);

        Storage::disk('local')->assertExists($questionPath);
        Storage::disk('local')->assertExists($optionPath);

        $this->actingAs($professional)
            ->deleteJson(
                route(
                    'professional.questionnaires.questions.destroy',
                    [$questionnaire, $question]
                ),
                ['revision' => $question->fresh()->editorRevision()]
            )
            ->assertOk();

        $this->assertDatabaseMissing(
            'questionnaire_questions',
            ['id' => $question->id]
        );

        $this->assertDatabaseMissing(
            'question_options',
            ['id' => $option->id]
        );

        Storage::disk('local')->assertMissing($questionPath);
        Storage::disk('local')->assertMissing($optionPath);
    }

    public function test_deleting_questionnaire_removes_all_its_images(): void
    {
        [$professional, $questionnaire, $question] =
            $this->createScenario();

        $this->uploadImage(
            $professional,
            $questionnaire,
            $question
        );

        $firstPath = $question->fresh()->image_path;

        $secondPath = app(QuestionnaireImageService::class)
            ->store(
                UploadedFile::fake()->image('second.jpg')
            );

        $optionPath = app(QuestionnaireImageService::class)
            ->store(
                UploadedFile::fake()->image('option.png')
            );

        $secondQuestion = $questionnaire->questions()->create([
            'question_text' => 'Segunda pregunta',
            'question_type' => 'image_choice',
            'position' => 2,
            'image_path' => $secondPath,
        ]);

        $secondQuestion->options()->create([
            'option_text' => 'Primera opción',
            'position' => 1,
            'image_path' => $optionPath,
        ]);

        $unrelatedPath = app(QuestionnaireImageService::class)
            ->store(
                UploadedFile::fake()->image('unrelated.jpg')
            );

        $otherQuestionnaire = $professional
            ->professionalProfile
            ->questionnaires()
            ->create([
                'title' => 'Cuestionario independiente',
                'is_active' => true,
            ]);

        $otherQuestionnaire->questions()->create([
            'question_text' => 'Pregunta independiente',
            'question_type' => 'written',
            'position' => 1,
            'image_path' => $unrelatedPath,
        ]);

        $this->actingAs($professional)
            ->delete(
                route(
                    'professional.questionnaires.destroy',
                    $questionnaire
                )
            )
            ->assertRedirect(
                route('professional.questionnaires.index')
            )
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing(
            'questionnaires',
            ['id' => $questionnaire->id]
        );

        Storage::disk('local')->assertMissing($firstPath);
        Storage::disk('local')->assertMissing($secondPath);
        Storage::disk('local')->assertMissing($optionPath);

        Storage::disk('local')->assertExists($unrelatedPath);
    }

    public function test_removing_option_also_removes_its_image(): void
    {
        [$professional, $questionnaire, $question] =
            $this->createScenario();

        $question->update([
            'question_type' => 'image_choice',
        ]);

        $first = $question->options()->create([
            'option_text' => 'Primera opción',
            'position' => 1,
        ]);

        $second = $question->options()->create([
            'option_text' => 'Segunda opción',
            'position' => 2,
        ]);

        $path = app(QuestionnaireImageService::class)
            ->store(
                UploadedFile::fake()->image('removed.jpg')
            );

        $third = $question->options()->create([
            'option_text' => 'Tercera opción',
            'position' => 3,
            'image_path' => $path,
        ]);

        Storage::disk('local')->assertExists($path);

        $this->actingAs($professional)
            ->putJson(
                route(
                    'professional.questionnaires.questions.update',
                    [$questionnaire, $question]
                ),
                [
                    'question_text' => 'Selecciona una opción',
                    'question_type' => 'image_choice',
                    'revision' => $question->editorRevision(),
                    'options' => [
                        'Primera opción',
                        'Segunda opción',
                    ],
                    'option_ids' => [
                        $first->id,
                        $second->id,
                    ],
                ]
            )
            ->assertOk();

        $this->assertDatabaseMissing(
            'question_options',
            ['id' => $third->id]
        );

        Storage::disk('local')->assertMissing($path);
    }
    public function test_failed_replacement_preserves_previous_image_and_cleans_partial_write(): void
    {
        [$professional, $questionnaire, $question] = $this->createScenario();
        $this->uploadImage($professional, $questionnaire, $question);
        $oldPath = $question->fresh()->image_path;
        $oldRevision = $question->fresh()->editorRevision();
        $disk = Storage::disk('local');
        $failingDisk = \Mockery::mock(\Illuminate\Filesystem\FilesystemAdapter::class);
        $failingDisk->shouldReceive('put')->once()->andReturnUsing(function ($path) use ($disk) {
            $disk->put($path, 'partial file');
            return false;
        });
        $failingDisk->shouldReceive('delete')->once()->andReturnUsing(fn ($path) => $disk->delete($path));
        Storage::set('local', $failingDisk);

        try {
            $this->actingAs($professional)->post($this->imageRoute('store', $questionnaire, $question), [
                'revision' => $oldRevision,
                'image' => UploadedFile::fake()->image('replacement.png'),
            ], ['Accept' => 'application/json'])->assertUnprocessable()
                ->assertJsonPath('errors.image.0', 'No se pudo guardar la imagen.');
        } finally {
            Storage::set('local', $disk);
        }

        $this->assertSame($oldPath, $question->fresh()->image_path);
        $this->assertSame($oldRevision, $question->fresh()->editorRevision());
        $this->assertSame([$oldPath], $disk->allFiles());
        $this->uploadImage($professional, $questionnaire, $question);
        $disk->assertMissing($oldPath);
    }

    public function test_unverified_professional_cannot_access_image_and_upload_is_rate_limited(): void
    {
        [$professional, $questionnaire, $question] = $this->createScenario();
        $professional->forceFill(['email_verified_at' => null])->save();
        $url = $this->imageRoute('store', $questionnaire, $question);

        $this->actingAs($professional)->getJson($url)->assertForbidden();
        $this->postJson($url)->assertForbidden();
        $this->deleteJson($url)->assertForbidden();

        $this->travel(61)->seconds();
        $professional->forceFill(['email_verified_at' => now()])->save();
        for ($i = 0; $i < 20; $i++) {
            $this->actingAs($professional)->postJson($url)->assertUnprocessable();
        }
        $this->postJson($url)->assertTooManyRequests();
    }

    public function test_image_mutations_require_csrf_in_web_middleware(): void
    {
        $this->app->bind(PreventRequestForgery::class, fn ($app) => new class(
            $app, $app['encrypter'],
        ) extends PreventRequestForgery
        {
            protected function runningUnitTests()
            {
                return false;
            }
        });

        [$professional, $questionnaire, $question] = $this->createScenario();
        $url = $this->imageRoute('store', $questionnaire, $question);
        $revision = $question->fresh()->editorRevision();
        $this->actingAs($professional)->withSession(['_token' => 'fixture-token']);
        $this->post($url, [
            'revision' => $revision,
            'image' => UploadedFile::fake()->image('fixture.png'),
        ], ['Accept' => 'application/json'])->assertStatus(419);
        $this->deleteJson($url, ['revision' => $revision])->assertStatus(419);
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->post($url, [
            'revision' => $revision,
            'image' => UploadedFile::fake()->image('fixture.png'),
        ], ['Accept' => 'application/json', 'X-CSRF-TOKEN' => 'fixture-token'])->assertCreated();
    }

    public function test_first_stale_autosave_cannot_adopt_another_tabs_image_revision(): void
    {
        [$professional, $questionnaire, $question] = $this->createScenario();
        $initial = $question->fresh();
        $this->uploadImage($professional, $questionnaire, $question);
        $saved = $question->fresh();

        $this->putJson(route('professional.questionnaires.questions.update', [$questionnaire, $question]), [
            'revision' => $initial->editorRevision(),
            'question_text' => $initial->question_text,
            'question_type' => $initial->question_type,
            'is_required' => $initial->is_required,
        ])->assertConflict();

        $this->assertSame($saved->image_path, $question->fresh()->image_path);
        $this->assertSame([$saved->image_path], Storage::disk('local')->allFiles());
    }

    public function test_stale_replace_after_replace_or_delete_does_not_touch_storage(): void
    {
        [$professional, $questionnaire, $question] = $this->createScenario();
        $url = $this->imageRoute('store', $questionnaire, $question);
        $this->uploadImage($professional, $questionnaire, $question);
        $original = $question->fresh();
        $upload = fn (string $revision) => $this->post($url, [
            'revision' => $revision,
            'image' => UploadedFile::fake()->image('fixture.png'),
        ], ['Accept' => 'application/json']);

        $replacement = $upload($original->editorRevision())->assertCreated();
        $current = $question->fresh();
        $this->assertSame($current->editorRevision(), $replacement->json('revision'));
        $this->assertNotSame($original->editorRevision(), $current->editorRevision());
        $upload($original->editorRevision())->assertConflict(); // Includes a replay after a lost success response.
        $this->assertSame([$current->image_path], Storage::disk('local')->allFiles());
        $this->assertSame($current->image_path, $question->fresh()->image_path);
        $this->get($url)->assertOk();

        $removed = $this->deleteJson($url, ['revision' => $current->editorRevision()])
            ->assertOk()->assertJsonPath('image_url', null);
        $this->assertNotSame($current->editorRevision(), $removed->json('revision'));
        $upload($current->editorRevision())->assertConflict();
        $this->get($url)->assertNotFound();
        $this->assertNull($question->fresh()->image_path);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_stale_upload_after_text_save_conflicts_but_other_question_remains_editable(): void
    {
        [$professional, $questionnaire, $question] = $this->createScenario();
        $other = $questionnaire->questions()->create([
            'question_text' => 'Pregunta independiente',
            'question_type' => 'written',
            'position' => 2,
            'is_required' => false,
        ]);
        $revision = $question->fresh()->editorRevision();
        $otherRevision = $other->fresh()->editorRevision();
        $this->actingAs($professional)->putJson(route('professional.questionnaires.questions.update', [$questionnaire, $question]), [
            'revision' => $revision,
            'question_text' => 'Texto de otra pestaña',
            'question_type' => 'written',
        ])->assertOk();
        $this->post($this->imageRoute('store', $questionnaire, $question), [
            'revision' => $revision,
            'image' => UploadedFile::fake()->image('fixture.png'),
        ], ['Accept' => 'application/json'])->assertConflict();
        $this->assertSame('Texto de otra pestaña', $question->fresh()->question_text);
        $this->assertNull($question->fresh()->image_path);
        $this->assertSame([], Storage::disk('local')->allFiles());

        $this->post($this->imageRoute('store', $questionnaire, $other), [
            'revision' => $otherRevision,
            'image' => UploadedFile::fake()->image('other.png'),
        ], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('question_id', $other->id);
        $this->assertSame([$other->fresh()->image_path], Storage::disk('local')->allFiles());
    }

    private function uploadImage(
        User $professional,
        $questionnaire,
        QuestionnaireQuestion $question
    ): void {
        $this->actingAs($professional)
            ->postJson(
                $this->imageRoute('store', $questionnaire, $question),
                [
                    'image' => UploadedFile::fake()
                        ->image('question.jpg', 800, 600),
                    'revision' => $question->fresh()->editorRevision(),
                ]
            )
            ->assertCreated();
    }

    private function imageRoute(
        string $action,
        $questionnaire,
        QuestionnaireQuestion $question
    ): string {
        return route(
            'professional.questionnaires.questions.image.'.$action,
            [$questionnaire, $question]
        );
    }

    private function createScenario(
        string $email = 'image-professional@example.com',
        string $license = 'IMAGE-PROFESSIONAL-001'
    ): array {
        $professional = User::factory()
            ->professional()
            ->create([
                'email' => $email,
            ]);

        $profile = $professional
            ->professionalProfile()
            ->create([
                'specialty' => 'Psicopedagogía',
                'license_number' => $license,
                'years_experience' => 5,
                'biography' => 'Profesional de prueba.',
            ]);

        $questionnaire = $profile
            ->questionnaires()
            ->create([
                'title' => 'Cuestionario con imágenes',
                'description' => 'Cuestionario de prueba.',
                'instructions' => 'Responde las preguntas.',
                'is_active' => true,
                'visibility' => 'private',
            ]);

        $question = $questionnaire
            ->questions()
            ->create([
                'question_text' => '¿Qué observas en la imagen?',
                'question_type' => 'written',
                'is_required' => true,
                'position' => 1,
            ]);

        return [
            $professional,
            $questionnaire,
            $question,
        ];
    }
}
