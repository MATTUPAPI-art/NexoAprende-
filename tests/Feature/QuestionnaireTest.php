<?php

namespace Tests\Feature;

use App\Models\ProfessionalProfile;
use App\Models\Questionnaire;
use App\Models\QuestionnaireQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QuestionnaireTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_open_questionnaire_management(): void
    {
        $this->get(
            route('professional.questionnaires.index')
        )->assertRedirect(route('login'));

        $this->get(
            route('professional.questionnaires.create')
        )->assertRedirect(route('login'));
    }

    public function test_tutor_cannot_manage_questionnaires(): void
    {
        $tutor = User::factory()
            ->tutor()
            ->create();

        $this->actingAs($tutor)
            ->get(route('professional.questionnaires.index'))
            ->assertForbidden();

        $this->actingAs($tutor)
            ->get(route('professional.questionnaires.create'))
            ->assertForbidden();

        $this->actingAs($tutor)
            ->post(
                route('professional.questionnaires.store'),
                [
                    'title' => 'Intento del tutor',
                ]
            )
            ->assertForbidden();

        $this->assertDatabaseMissing('questionnaires', [
            'title' => 'Intento del tutor',
        ]);
    }

    public function test_professional_can_open_questionnaire_creation_form(): void
    {
        [$professional] = $this->createProfessional();

        $this->actingAs($professional)
            ->get(route('professional.questionnaires.create'))
            ->assertOk()
            ->assertSee('cuestionario', false);
    }

    public function test_professional_only_sees_own_questionnaires(): void
    {
        [$professional, $profile] =
            $this->createProfessional();

        [, $otherProfile] =
            $this->createProfessional(
                email: 'otro@example.com',
                license: 'PSP-OTRO-001'
            );

        $profile->questionnaires()->create([
            'title' => 'Cuestionario propio',
            'description' => 'Visible para su propietario.',
            'instructions' => null,
            'is_active' => true,
        ]);

        $otherProfile->questionnaires()->create([
            'title' => 'Cuestionario ajeno',
            'description' => 'No debe ser visible.',
            'instructions' => null,
            'is_active' => true,
        ]);

        $this->actingAs($professional)
            ->get(route('professional.questionnaires.index'))
            ->assertOk()
            ->assertSee('Cuestionario propio')
            ->assertDontSee('Cuestionario ajeno');
    }

    public function test_professional_can_create_questionnaire(): void
    {
        [$professional, $profile] =
            $this->createProfessional();

        $response = $this
            ->actingAs($professional)
            ->post(
                route('professional.questionnaires.store'),
                [
                    'title' => 'Hábitos de estudio',
                    'description' =>
                        'Cuestionario de acompañamiento.',
                    'instructions' =>
                        'Responde con tranquilidad.',
                    'is_active' => '1',
                ]
            );

        $questionnaire = Questionnaire::query()
            ->where('title', 'Hábitos de estudio')
            ->firstOrFail();

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(
                route(
                    'professional.questionnaires.edit',
                    $questionnaire
                )
            )
            ->assertSessionHas(
                'success',
                'Cuestionario creado correctamente. '
                .'Ahora puedes agregar preguntas.'
            );

        $this->assertDatabaseHas('questionnaires', [
            'id' => $questionnaire->id,
            'professional_profile_id' => $profile->id,
            'title' => 'Hábitos de estudio',
            'description' =>
                'Cuestionario de acompañamiento.',
            'instructions' =>
                'Responde con tranquilidad.',
            'is_active' => true,
        ]);
    }

    public function test_questionnaire_creation_validates_required_title(): void
    {
        [$professional] = $this->createProfessional();

        $this->actingAs($professional)
            ->post(
                route('professional.questionnaires.store'),
                [
                    'title' => '',
                    'description' => 'Sin título.',
                    'is_active' => '1',
                ]
            )
            ->assertSessionHasErrors('title');

        $this->assertDatabaseCount('questionnaires', 0);
    }

    public function test_professional_can_open_own_questionnaire_edit_form(): void
    {
        [$professional, $profile] =
            $this->createProfessional();

        $questionnaire = $profile
            ->questionnaires()
            ->create([
                'title' => 'Desarrollo de lectura',
                'description' => 'Descripción de prueba.',
                'instructions' => 'Lee cada pregunta.',
                'is_active' => true,
            ]);

        $question = $questionnaire
            ->questions()
            ->create([
                'question_text' => '¿Te gusta leer?',
                'question_type' =>
                    QuestionnaireQuestion::TYPE_SINGLE_CHOICE,
                'is_required' => true,
                'position' => 1,
            ]);

        $question->options()->create([
            'option_text' => 'Sí',
            'position' => 1,
        ]);

        $this->actingAs($professional)
            ->get(
                route(
                    'professional.questionnaires.edit',
                    $questionnaire
                )
            )
            ->assertOk()
            ->assertSee('Desarrollo de lectura')
            ->assertSee('¿Te gusta leer?')
            ->assertSee('Sí');
    }

    public function test_professional_can_update_own_questionnaire(): void
    {
        [$professional, $profile] =
            $this->createProfessional();

        $questionnaire = $profile
            ->questionnaires()
            ->create([
                'title' => 'Título anterior',
                'description' => 'Descripción anterior.',
                'instructions' => 'Instrucciones anteriores.',
                'is_active' => true,
            ]);

        $response = $this
            ->actingAs($professional)
            ->put(
                route(
                    'professional.questionnaires.update',
                    $questionnaire
                ),
                [
                    'title' => 'Título actualizado',
                    'revision' => $questionnaire->metadataRevision(),
                    'description' =>
                        'Descripción actualizada.',
                    'instructions' =>
                        'Instrucciones actualizadas.',
                ]
            );

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(
                route(
                    'professional.questionnaires.edit',
                    $questionnaire
                )
            )
            ->assertSessionHas(
                'success',
                'Cuestionario actualizado correctamente.'
            );

        $this->assertDatabaseHas('questionnaires', [
            'id' => $questionnaire->id,
            'professional_profile_id' => $profile->id,
            'title' => 'Título actualizado',
            'description' => 'Descripción actualizada.',
            'instructions' => 'Instrucciones actualizadas.',
            'is_active' => false,
        ]);
    }

    public function test_professional_cannot_manage_another_professionals_questionnaire(): void
    {
        [$professional] = $this->createProfessional();

        [, $otherProfile] =
            $this->createProfessional(
                email: 'propietario@example.com',
                license: 'PSP-PROPIETARIO-001'
            );

        $questionnaire = $otherProfile
            ->questionnaires()
            ->create([
                'title' => 'Cuestionario protegido',
                'description' => null,
                'instructions' => null,
                'is_active' => true,
            ]);

        $this->actingAs($professional)
            ->get(
                route(
                    'professional.questionnaires.edit',
                    $questionnaire
                )
            )
            ->assertNotFound();

        $this->actingAs($professional)
            ->put(
                route(
                    'professional.questionnaires.update',
                    $questionnaire
                ),
                [
                    'title' => 'Intento de modificación',
                ]
            )
            ->assertNotFound();

        $this->actingAs($professional)
            ->delete(
                route(
                    'professional.questionnaires.destroy',
                    $questionnaire
                )
            )
            ->assertNotFound();

        $this->assertDatabaseHas('questionnaires', [
            'id' => $questionnaire->id,
            'professional_profile_id' => $otherProfile->id,
            'title' => 'Cuestionario protegido',
        ]);
    }

    public function test_deleting_questionnaire_cascades_questions_and_options(): void
    {
        [$professional, $profile] =
            $this->createProfessional();

        $questionnaire = $profile
            ->questionnaires()
            ->create([
                'title' => 'Cuestionario eliminable',
                'description' => null,
                'instructions' => null,
                'is_active' => true,
            ]);

        $question = $questionnaire
            ->questions()
            ->create([
                'question_text' => 'Pregunta eliminable',
                'question_type' =>
                    QuestionnaireQuestion::TYPE_SINGLE_CHOICE,
                'is_required' => true,
                'position' => 1,
            ]);

        $option = $question->options()->create([
            'option_text' => 'Opción eliminable',
            'position' => 1,
        ]);

        $response = $this
            ->actingAs($professional)
            ->delete(
                route(
                    'professional.questionnaires.destroy',
                    $questionnaire
                )
            );

        $response
            ->assertRedirect(
                route('professional.questionnaires.index')
            )
            ->assertSessionHas(
                'success',
                'Cuestionario eliminado correctamente.'
            );

        $this->assertDatabaseMissing('questionnaires', [
            'id' => $questionnaire->id,
        ]);

        $this->assertDatabaseMissing(
            'questionnaire_questions',
            [
                'id' => $question->id,
            ]
        );

        $this->assertDatabaseMissing('question_options', [
            'id' => $option->id,
        ]);
    }

    public function test_builder_metadata_persists_without_invalidating_question_or_image_revisions(): void
    {
        $this->withoutVite();
        Storage::fake('local');
        [$owner, $profile] = $this->createProfessional();
        $form = $profile->questionnaires()->create(['title' => 'Inicial', 'is_active' => true]);
        $question = $form->questions()->create([
            'question_text' => 'Pregunta ficticia',
            'question_type' => 'single_choice',
            'is_required' => false,
        ]);
        $path = 'questionnaires/images/00000000-0000-4000-8000-000000000001.webp';
        Storage::disk('local')->put($path, 'fixture');
        $first = $question->options()->create(['option_text' => 'Uno', 'position' => 1, 'image_path' => $path]);
        $second = $question->options()->create(['option_text' => 'Dos', 'position' => 2]);
        $questionRevision = $question->fresh()->editorRevision();
        $url = route('professional.questionnaires.update', $form);
        $builder = route('professional.questionnaires.builder', $form);
        $this->actingAs($owner)->get($builder)->assertOk()
            ->assertSee('data-metadata-revision="'.$form->metadataRevision().'"', false)
            ->assertSee('Audiencia prevista');

        $saved = $this->putJson($url, [
            'revision' => $form->metadataRevision(),
            'title' => 'Práctica de lectura',
            'description' => 'Lee la descripción.',
            'instructions' => 'Completa las preguntas.',
            'visibility' => 'assigned',
            'is_active' => false,
        ])->assertOk()->assertJsonPath('metadata.is_active', false)
            ->assertJsonPath('metadata.visibility', 'assigned');
        $savedRevision = $saved->json('revision');
        $this->assertSame($form->fresh()->metadataRevision(), $savedRevision);
        $this->get($builder)->assertOk()->assertSee('Práctica de lectura')
            ->assertSee('Lee la descripción.')->assertSee('Completa las preguntas.');
        $this->assertSame($questionRevision, $question->fresh()->editorRevision());
        $this->assertSame($path, $first->fresh()->image_path);
        Storage::disk('local')->assertExists($path);

        $questionSave = $this->putJson(route('professional.questionnaires.questions.update', [$form, $question]), [
            'revision' => $questionRevision,
            'question_text' => 'Pregunta editada',
            'question_type' => 'single_choice',
            'options' => ['Uno', 'Dos'],
            'option_ids' => [$first->id, $second->id],
        ])->assertOk();
        $this->post(route('professional.questionnaires.questions.image.store', [$form, $question]), [
            'revision' => $questionSave->json('revision'),
            'image' => UploadedFile::fake()->image('fixture.png'),
        ], ['Accept' => 'application/json'])->assertCreated();
        $this->assertSame($savedRevision, $form->fresh()->metadataRevision());
        $this->putJson($url, [
            'revision' => $savedRevision, 'title' => 'Título después de la imagen',
            'description' => null, 'instructions' => null, 'is_active' => true,
        ])->assertOk()->assertJsonPath('metadata.description', null)->assertJsonPath('metadata.instructions', null);
        $this->assertSame('Pregunta editada', $question->fresh()->question_text);
        $this->assertSame($path, $first->fresh()->image_path);
        Storage::disk('local')->assertExists($question->fresh()->image_path);
    }

    public function test_builder_metadata_validates_fields_and_defers_public_audience(): void
    {
        [$owner, $profile] = $this->createProfessional();
        $form = $profile->questionnaires()->create(['title' => 'Inicial', 'is_active' => true]);
        $url = route('professional.questionnaires.update', $form);
        $payload = ['revision' => $form->metadataRevision(), 'title' => 'Título válido', 'is_active' => true];
        $this->actingAs($owner)->putJson($url, [...$payload, 'title' => '  '])
            ->assertUnprocessable()->assertJsonValidationErrors('title');
        $this->putJson($url, [
            ...$payload,
            'title' => str_repeat('a', 121),
            'description' => str_repeat('b', 1001),
            'instructions' => str_repeat('c', 1501),
        ])->assertUnprocessable()->assertJsonValidationErrors(['title', 'description', 'instructions']);
        $this->putJson($url, [...$payload, 'visibility' => 'public'])
            ->assertUnprocessable()->assertJsonValidationErrors('visibility');
        $this->assertSame('private', $form->fresh()->visibility);
        $this->assertSame('Inicial', $form->fresh()->title);
    }

    public function test_stale_metadata_conflicts_in_builder_and_legacy_but_lost_confirmation_can_be_reconciled(): void
    {
        [$owner, $profile] = $this->createProfessional();
        $form = $profile->questionnaires()->create(['title' => 'Inicial', 'is_active' => true]);
        $url = route('professional.questionnaires.update', $form);
        $payload = ['revision' => $form->metadataRevision(), 'title' => 'Confirmado', 'is_active' => true];
        $this->actingAs($owner)->putJson($url, $payload)->assertOk();
        $this->putJson($url, $payload)->assertConflict();
        $this->putJson($url, [...$payload, 'reconcile' => true, 'title' => 'Otro cambio'])->assertConflict();
        $this->putJson($url, [...$payload, 'reconcile' => true])->assertOk()
            ->assertJsonPath('reconciled', true)
            ->assertJsonPath('revision', $form->fresh()->metadataRevision());
        $edit = route('professional.questionnaires.edit', $form);
        $this->from($edit)->put($url, [...$payload, 'title' => 'Formulario antiguo'])
            ->assertSessionHasErrors('revision')
            ->assertSessionHasInput('revision', $payload['revision']);
        $this->get($edit)
            ->assertSee('name="revision" value="'.$payload['revision'].'"', false);
        $this->assertSame('Confirmado', $form->fresh()->title);
    }

    public function test_reconciliation_at_base_revision_does_not_write_the_older_snapshot(): void
    {
        [$owner, $profile] = $this->createProfessional();
        $form = $profile->questionnaires()->create(['title' => 'Original', 'is_active' => true]);
        $url = route('professional.questionnaires.update', $form);
        $revision = $form->metadataRevision();
        $snapshot = ['revision' => $revision, 'title' => str_repeat('a', 121), 'is_active' => false];
        $this->actingAs($owner)->putJson($url, [...$snapshot, 'reconcile' => true])
            ->assertOk()->assertJsonPath('reconciled', false)
            ->assertJsonPath('revision', $revision)
            ->assertJsonPath('metadata.title', 'Original');
        $this->assertTrue($form->fresh()->is_active);
        $this->assertSame($revision, $form->fresh()->metadataRevision());

        $this->putJson($url, [...$snapshot, 'title' => 'Última edición válida'])
            ->assertOk()->assertJsonPath('reconciled', null);
        $this->putJson($url, [...$snapshot, 'reconcile' => true])->assertConflict();
        $this->assertSame('Última edición válida', $form->fresh()->title);
    }

    public function test_builder_metadata_requires_owner_and_blocks_both_write_formats_after_assignment(): void
    {
        [$owner, $profile] = $this->createProfessional();
        [$other] = $this->createProfessional('otro@example.com', 'PSP-OTRO');
        $form = $profile->questionnaires()->create(['title' => 'Inicial', 'is_active' => true]);
        $url = route('professional.questionnaires.update', $form);
        $payload = [
            'revision' => $form->metadataRevision(), 'title' => 'Cambiar',
            'description' => 'Descripción', 'instructions' => 'Instrucciones',
            'visibility' => 'assigned', 'is_active' => false,
        ];
        $this->putJson($url, $payload)->assertUnauthorized();
        $this->actingAs($other)->putJson($url, $payload)->assertNotFound();
        $tutor = User::factory()->tutor()->create();
        $this->actingAs($tutor)->putJson($url, $payload)->assertForbidden();
        $child = $tutor->childProfiles()->create(['name' => 'Perfil ficticio', 'age' => 10]);
        $form->assignments()->create(['child_profile_id' => $child->id]);
        $this->actingAs($owner)->putJson($url, $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('questionnaire');
        $this->putJson($url, [...$payload, 'reconcile' => true])
            ->assertUnprocessable()->assertJsonValidationErrors('questionnaire');
        $this->put($url, $payload)->assertSessionHasErrors('questionnaire');
        $this->assertSame('Inicial', $form->fresh()->title);
        $this->assertTrue($form->fresh()->is_active);
    }

    /**
     * @return array{0: User, 1: ProfessionalProfile}
     */
    private function createProfessional(
        string $email = 'profesional@example.com',
        string $license = 'PSP-TEST-001'
    ): array {
        $user = User::factory()
            ->professional()
            ->create([
                'email' => $email,
            ]);

        $profile = $user
            ->professionalProfile()
            ->create([
                'specialty' => 'Psicopedagogía',
                'license_number' => $license,
                'years_experience' => 5,
                'biography' =>
                    'Experiencia en acompañamiento educativo.',
            ]);

        return [$user, $profile];
    }
}
