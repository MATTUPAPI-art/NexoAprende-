<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QuestionOptionImageControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_professional_can_upload_option_image(): void
    {
        [$professional, $questionnaire, $question, $option] =
            $this->createScenario();

        $this->actingAs($professional)
            ->postJson(
                $this->imageRoute(
                    'store', $questionnaire, $question, $option
                ),
                [
                    'image' => UploadedFile::fake()
                        ->image('animal.jpg', 1920, 1080),
                    'revision' => $question->fresh()->editorRevision(),
                ]
            )
            ->assertCreated()
            ->assertJsonPath('option_id', $option->id)
            ->assertJsonStructure(['image_url', 'revision']);

        $path = $option->fresh()->image_path;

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

    public function test_professional_can_view_option_image(): void
    {
        [$professional, $questionnaire, $question, $option] =
            $this->createScenario();

        $this->uploadImage(
            $professional, $questionnaire, $question, $option
        );

        $response = $this->actingAs($professional)
            ->get(
                $this->imageRoute(
                    'show', $questionnaire, $question, $option
                )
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
                $option->fresh()->image_path
            ),
            $response->streamedContent()
        );
    }

    public function test_professional_can_replace_option_image(): void
    {
        [$professional, $questionnaire, $question, $option] =
            $this->createScenario();

        $this->uploadImage(
            $professional, $questionnaire, $question, $option
        );

        $oldPath = $option->fresh()->image_path;

        $this->uploadImage(
            $professional, $questionnaire, $question, $option
        );

        $newPath = $option->fresh()->image_path;

        $this->assertNotSame($oldPath, $newPath);

        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($newPath);
    }

    public function test_removing_image_preserves_option(): void
    {
        [$professional, $questionnaire, $question, $option] =
            $this->createScenario();

        $this->uploadImage(
            $professional, $questionnaire, $question, $option
        );

        $oldPath = $option->fresh()->image_path;

        $this->actingAs($professional)
            ->deleteJson(
                $this->imageRoute(
                    'destroy', $questionnaire, $question, $option
                ),
                ['revision' => $question->fresh()->editorRevision()],
            )
            ->assertOk()
            ->assertJsonPath('image_url', null);

        $this->assertNull($option->fresh()->image_path);

        Storage::disk('local')->assertMissing($oldPath);

        $this->assertDatabaseHas('question_options', [
            'id' => $option->id,
            'option_text' => 'Perro',
        ]);
    }

    public function test_other_professional_cannot_manage_option_image(): void
    {
        [$professional, $questionnaire, $question, $option] =
            $this->createScenario();

        $this->uploadImage(
            $professional, $questionnaire, $question, $option
        );

        $originalPath = $option->fresh()->image_path;

        [$otherProfessional] = $this->createScenario(
            'other-option@example.com',
            'OPTION-OTHER-002'
        );

        $url = $this->imageRoute(
            'show', $questionnaire, $question, $option
        );

        $this->actingAs($otherProfessional)
            ->getJson($url)
            ->assertNotFound();

        $this->actingAs($otherProfessional)
            ->postJson($url, [
                'image' => UploadedFile::fake()
                    ->image('unauthorized.jpg'),
            ])
            ->assertNotFound();

        $this->actingAs($otherProfessional)
            ->deleteJson($url)
            ->assertNotFound();

        $this->assertSame(
            $originalPath,
            $option->fresh()->image_path
        );

        Storage::disk('local')->assertExists($originalPath);
    }

    public function test_tutor_cannot_manage_option_image(): void
    {
        [, $questionnaire, $question, $option] =
            $this->createScenario();

        $tutor = User::factory()->tutor()->create();

        $url = $this->imageRoute(
            'show', $questionnaire, $question, $option
        );

        $this->actingAs($tutor)
            ->getJson($url)
            ->assertForbidden();

        $this->actingAs($tutor)
            ->postJson($url, [
                'image' => UploadedFile::fake()
                    ->image('unauthorized.jpg'),
            ])
            ->assertForbidden();

        $this->actingAs($tutor)
            ->deleteJson($url)
            ->assertForbidden();
    }

    public function test_guest_cannot_manage_option_image(): void
    {
        [, $questionnaire, $question, $option] =
            $this->createScenario();

        $url = $this->imageRoute(
            'show', $questionnaire, $question, $option
        );

        $this->getJson($url)
            ->assertUnauthorized();

        $this->postJson($url, [
            'image' => UploadedFile::fake()
                ->image('guest.jpg'),
        ])->assertUnauthorized();

        $this->deleteJson($url)
            ->assertUnauthorized();
    }

    public function test_invalid_option_image_is_rejected(): void
    {
        [$professional, $questionnaire, $question, $option] =
            $this->createScenario();

        $this->actingAs($professional)
            ->postJson(
                $this->imageRoute(
                    'store', $questionnaire, $question, $option
                ),
                [
                    'image' => UploadedFile::fake()
                        ->createWithContent(
                            'invalid.jpg',
                            'Not an image.'
                        ),
                    'revision' => $question->fresh()->editorRevision(),
                ]
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('image');

        $this->assertNull($option->fresh()->image_path);

        $this->assertSame(
            [],
            Storage::disk('local')->allFiles()
        );
    }

    public function test_option_from_another_question_is_rejected(): void
    {
        [$professional, $questionnaire, $question, $option] =
            $this->createScenario();

        $otherQuestion = $questionnaire
            ->questions()
            ->create([
                'question_text' => 'Otra pregunta',
                'question_type' => 'image_choice',
                'position' => 2,
            ]);

        $url = $this->imageRoute(
            'show',
            $questionnaire,
            $otherQuestion,
            $option
        );

        $this->actingAs($professional)
            ->getJson($url)
            ->assertNotFound();

        $this->actingAs($professional)
            ->postJson($url, [
                'image' => UploadedFile::fake()
                    ->image('incorrect.jpg'),
            ])
            ->assertNotFound();

        $this->actingAs($professional)
            ->deleteJson($url)
            ->assertNotFound();

        $this->assertNull($option->fresh()->image_path);
    }

    public function test_missing_option_image_returns_not_found(): void
    {
        [$professional, $questionnaire, $question, $option] =
            $this->createScenario();

        $this->actingAs($professional)
            ->getJson(
                $this->imageRoute(
                    'show', $questionnaire, $question, $option
                )
            )
            ->assertNotFound();
    }

    public function test_image_revision_coordinates_with_autosave_and_rejects_stale_media_mutations(): void
    {
        $this->withoutVite();
        [$professional, $questionnaire, $question, $option] = $this->createScenario();
        $second = $question->options()->create(['option_text' => 'Segunda opción', 'position' => 2]);
        $initial = $question->fresh()->editorRevision();
        $url = $this->imageRoute('store', $questionnaire, $question, $option);
        $updateUrl = route('professional.questionnaires.questions.update', [$questionnaire, $question]);
        $this->actingAs($professional);

        $this->deleteJson($url)->assertUnprocessable()->assertJsonValidationErrors('revision');
        $upload = $this->post($url, [
            'revision' => $initial,
            'image' => UploadedFile::fake()->image('private-original.jpg'),
        ], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('option_id', $option->id);
        $afterUpload = $upload->json('revision');
        $path = $option->fresh()->image_path;
        $this->assertNotSame($initial, $afterUpload);
        $this->assertSame($afterUpload, $question->fresh()->editorRevision());
        $this->assertSame(hash('sha256', $path), $upload->json('image_version'));

        $this->deleteJson($url, ['revision' => $initial])->assertConflict();
        $this->post($url, [
            'revision' => $initial,
            'image' => UploadedFile::fake()->image('stale.png'),
        ], ['Accept' => 'application/json'])->assertConflict();
        $this->assertSame([$path], Storage::disk('local')->allFiles());

        $payload = [
            'question_text' => 'Pregunta editada',
            'question_type' => 'image_choice',
            'options' => ['Texto editado', 'Segunda opción'],
            'option_ids' => [$option->id, $second->id],
        ];
        $this->putJson($updateUrl, [...$payload, 'revision' => $initial])->assertConflict();
        $save = $this->putJson($updateUrl, [...$payload, 'revision' => $afterUpload])
            ->assertOk()
            ->assertJsonPath('question.options.0.id', $option->id)
            ->assertJsonPath('media.options.'.$option->id, hash('sha256', $path))
            ->assertJsonMissingPath('question.image_path')
            ->assertJsonMissingPath('question.options.0.image_path');
        $this->assertSame($path, $option->fresh()->image_path);
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->get(route('professional.questionnaires.builder', $questionnaire))
            ->assertOk()
            ->assertSee('src="'.$url.'"', false)
            ->assertDontSee($path);

        $this->post($url, [
            'revision' => $afterUpload,
            'image' => UploadedFile::fake()->image('stale-after-option-edit.png'),
        ], ['Accept' => 'application/json'])->assertConflict();
        $this->deleteJson($url, ['revision' => $afterUpload])->assertConflict();
        $this->assertSame([$path], Storage::disk('local')->allFiles());
        $this->assertSame($path, $option->fresh()->image_path);
        $delete = $this->deleteJson($url, ['revision' => $save->json('revision')])->assertOk()
            ->assertJsonPath('image_url', null)
            ->assertJsonPath('image_version', null);
        $this->assertSame($question->fresh()->editorRevision(), $delete->json('revision'));
        $this->assertNull($option->fresh()->image_path);
        Storage::disk('local')->assertMissing($path);
    }

    private function uploadImage(
        $professional,
        $questionnaire,
        $question,
        $option
    ): void {
        $this->actingAs($professional)
            ->postJson(
                $this->imageRoute(
                    'store', $questionnaire, $question, $option
                ),
                [
                    'revision' => $question->fresh()->editorRevision(),
                    'image' => UploadedFile::fake()
                        ->image('option.jpg', 800, 600),
                ]
            )
            ->assertCreated();
    }

    private function imageRoute(
        string $action,
        $questionnaire,
        $question,
        $option
    ): string {
        return route(
            'professional.questionnaires.questions.options.image.'
                .$action,
            [$questionnaire, $question, $option]
        );
    }

    private function createScenario(
        string $email = 'option-image@example.com',
        string $license = 'OPTION-IMAGE-001'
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
                'title' => 'Cuestionario visual',
                'is_active' => true,
                'visibility' => 'private',
            ]);

        $question = $questionnaire
            ->questions()
            ->create([
                'question_text' => 'Selecciona un animal',
                'question_type' => 'image_choice',
                'is_required' => true,
                'position' => 1,
            ]);

        $option = $question->options()->create([
            'option_text' => 'Perro',
            'position' => 1,
        ]);

        $question->options()->create([
            'option_text' => 'Gato',
            'position' => 2,
        ]);

        return [
            $professional,
            $questionnaire,
            $question,
            $option,
        ];
    }
}
