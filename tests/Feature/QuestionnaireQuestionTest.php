<?php

namespace Tests\Feature;

use App\Models\ProfessionalProfile;
use App\Models\Questionnaire;
use App\Models\QuestionnaireQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Facades\Storage;
use App\Services\QuestionnaireImageService;

class QuestionnaireQuestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_create_questionnaire_question(): void
    {
        [, , $questionnaire] =
            $this->createQuestionnaire();

        $this->post(
            route(
                'professional.questionnaires.questions.store',
                $questionnaire
            ),
            [
                'question_text' => 'Pregunta no autorizada',
                'question_type' =>
                    QuestionnaireQuestion::TYPE_WRITTEN,
            ]
        )->assertRedirect(route('login'));

        $this->assertDatabaseCount(
            'questionnaire_questions',
            0
        );
    }

    public function test_professional_can_create_written_question(): void
    {
        [$professional, , $questionnaire] =
            $this->createQuestionnaire();

        $response = $this
            ->actingAs($professional)
            ->post(
                route(
                    'professional.questionnaires.questions.store',
                    $questionnaire
                ),
                [
                    'question_text' =>
                        '¿Cómo te sentiste durante la actividad?',
                    'question_type' =>
                        QuestionnaireQuestion::TYPE_WRITTEN,
                    'is_required' => '1',
                    'options' => [
                        'Esta opción debe ignorarse',
                    ],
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
                'Pregunta agregada correctamente.'
            );

        $question = QuestionnaireQuestion::query()
            ->where(
                'questionnaire_id',
                $questionnaire->id
            )
            ->firstOrFail();

        $this->assertSame(
            QuestionnaireQuestion::TYPE_WRITTEN,
            $question->question_type
        );

        $this->assertTrue($question->is_required);
        $this->assertSame(1, $question->position);

        $this->assertDatabaseMissing('question_options', [
            'questionnaire_question_id' => $question->id,
        ]);
    }

    public function test_professional_can_create_choice_question_with_options(): void
    {
        [$professional, , $questionnaire] =
            $this->createQuestionnaire();

        $response = $this
            ->actingAs($professional)
            ->post(
                route(
                    'professional.questionnaires.questions.store',
                    $questionnaire
                ),
                [
                    'question_text' =>
                        '¿Qué actividad prefieres?',
                    'question_type' =>
                        QuestionnaireQuestion::TYPE_SINGLE_CHOICE,
                    'is_required' => '1',
                    'options' => [
                        'Lectura',
                        'Memoria',
                        '',
                    ],
                ]
            );

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(
                route(
                    'professional.questionnaires.edit',
                    $questionnaire
                )
            );

        $question = QuestionnaireQuestion::query()
            ->where(
                'questionnaire_id',
                $questionnaire->id
            )
            ->firstOrFail();

        $this->assertDatabaseHas(
            'questionnaire_questions',
            [
                'id' => $question->id,
                'question_text' =>
                    '¿Qué actividad prefieres?',
                'question_type' =>
                    QuestionnaireQuestion::TYPE_SINGLE_CHOICE,
                'is_required' => true,
                'position' => 1,
            ]
        );

        $this->assertDatabaseHas('question_options', [
            'questionnaire_question_id' => $question->id,
            'option_text' => 'Lectura',
            'position' => 1,
        ]);

        $this->assertDatabaseHas('question_options', [
            'questionnaire_question_id' => $question->id,
            'option_text' => 'Memoria',
            'position' => 2,
        ]);

        $this->assertDatabaseCount('question_options', 2);
    }

    public function test_choice_question_requires_at_least_two_options(): void
    {
        [$professional, , $questionnaire] =
            $this->createQuestionnaire();

        $response = $this
            ->actingAs($professional)
            ->from(
                route(
                    'professional.questionnaires.edit',
                    $questionnaire
                )
            )
            ->post(
                route(
                    'professional.questionnaires.questions.store',
                    $questionnaire
                ),
                [
                    'question_text' =>
                        'Pregunta incompleta',
                    'question_type' =>
                        QuestionnaireQuestion::TYPE_MULTIPLE_CHOICE,
                    'options' => [
                        'Única opción',
                        '',
                    ],
                ]
            );

        $response
            ->assertRedirect(
                route(
                    'professional.questionnaires.edit',
                    $questionnaire
                )
            )
            ->assertSessionHasErrors('options');

        $this->assertDatabaseCount(
            'questionnaire_questions',
            0
        );

        $this->assertDatabaseCount(
            'question_options',
            0
        );
    }

    public function test_new_questions_receive_next_position(): void
    {
        [$professional, , $questionnaire] =
            $this->createQuestionnaire();

        $questionnaire->questions()->create([
            'question_text' => 'Primera pregunta',
            'question_type' =>
                QuestionnaireQuestion::TYPE_WRITTEN,
            'is_required' => true,
            'position' => 1,
        ]);

        $this->actingAs($professional)
            ->post(
                route(
                    'professional.questionnaires.questions.store',
                    $questionnaire
                ),
                [
                    'question_text' => 'Segunda pregunta',
                    'question_type' =>
                        QuestionnaireQuestion::TYPE_WRITTEN,
                ]
            )
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas(
            'questionnaire_questions',
            [
                'questionnaire_id' => $questionnaire->id,
                'question_text' => 'Segunda pregunta',
                'position' => 2,
            ]
        );
    }

    public function test_professional_can_update_question_and_replace_options(): void
    {
        [$professional, , $questionnaire] =
            $this->createQuestionnaire();

        $question = $questionnaire
            ->questions()
            ->create([
                'question_text' => 'Pregunta anterior',
                'question_type' =>
                    QuestionnaireQuestion::TYPE_SINGLE_CHOICE,
                'is_required' => true,
                'position' => 1,
            ]);

        $oldOption = $question->options()->create([
            'option_text' => 'Opción anterior',
            'position' => 1,
        ]);

        $question->options()->create([
            'option_text' => 'Segunda opción anterior',
            'position' => 2,
        ]);

        $response = $this
            ->actingAs($professional)
            ->put(
                route(
                    'professional.questionnaires.questions.update',
                    [
                        $questionnaire,
                        $question,
                    ]
                ),
                [
                    'question_text' =>
                        'Pregunta actualizada',
                    'revision' => $question->fresh()->editorRevision(),
                    'option_ids' => [null, null, null],
                    'question_type' =>
                        QuestionnaireQuestion::TYPE_MULTIPLE_CHOICE,
                    'options' => [
                        'Nueva opción uno',
                        'Nueva opción dos',
                        'Nueva opción tres',
                    ],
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
                'Pregunta actualizada correctamente.'
            );

        $this->assertDatabaseHas(
            'questionnaire_questions',
            [
                'id' => $question->id,
                'question_text' =>
                    'Pregunta actualizada',
                'question_type' =>
                    QuestionnaireQuestion::TYPE_MULTIPLE_CHOICE,
                'is_required' => false,
                'position' => 1,
            ]
        );

        $this->assertDatabaseMissing('question_options', [
            'id' => $oldOption->id,
        ]);

        foreach (
            [
                1 => 'Nueva opción uno',
                2 => 'Nueva opción dos',
                3 => 'Nueva opción tres',
            ] as $position => $option
        ) {
            $this->assertDatabaseHas('question_options', [
                'questionnaire_question_id' =>
                    $question->id,
                'option_text' => $option,
                'position' => $position,
            ]);
        }

        $this->assertSame(
            3,
            $question->fresh()->options()->count()
        );
    }

    public function test_professional_can_delete_question_and_its_options(): void
    {
        [$professional, , $questionnaire] =
            $this->createQuestionnaire();

        $question = $questionnaire
            ->questions()
            ->create([
                'question_text' =>
                    'Pregunta para eliminar',
                'question_type' =>
                    QuestionnaireQuestion::TYPE_SINGLE_CHOICE,
                'is_required' => true,
                'position' => 1,
            ]);

        $option = $question->options()->create([
            'option_text' => 'Opción para eliminar',
            'position' => 1,
        ]);

        $response = $this
            ->actingAs($professional)
            ->delete(
                route(
                    'professional.questionnaires.questions.destroy',
                    [
                        $questionnaire,
                        $question,
                    ]
                ),
                ['revision' => $question->fresh()->editorRevision()]
            );

        $response
            ->assertRedirect(
                route(
                    'professional.questionnaires.edit',
                    $questionnaire
                )
            )
            ->assertSessionHas(
                'success',
                'Pregunta eliminada correctamente.'
            );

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

    public function test_professional_cannot_manage_questions_from_another_professional(): void
    {
        [$owner, , $questionnaire] =
            $this->createQuestionnaire();

        $question = $questionnaire
            ->questions()
            ->create([
                'question_text' => 'Pregunta protegida',
                'question_type' =>
                    QuestionnaireQuestion::TYPE_WRITTEN,
                'is_required' => true,
                'position' => 1,
            ]);

        [$otherProfessional] =
            $this->createQuestionnaire(
                email: 'otro@example.com',
                license: 'PSP-OTRO-002',
                title: 'Cuestionario del otro'
            );

        $this->actingAs($otherProfessional)
            ->post(
                route(
                    'professional.questionnaires.questions.store',
                    $questionnaire
                ),
                [
                    'question_text' =>
                        'Intento de creación',
                    'question_type' =>
                        QuestionnaireQuestion::TYPE_WRITTEN,
                ]
            )
            ->assertNotFound();

        $this->actingAs($otherProfessional)
            ->put(
                route(
                    'professional.questionnaires.questions.update',
                    [
                        $questionnaire,
                        $question,
                    ]
                ),
                [
                    'question_text' =>
                        'Intento de modificación',
                    'question_type' =>
                        QuestionnaireQuestion::TYPE_WRITTEN,
                ]
            )
            ->assertNotFound();

        $this->actingAs($otherProfessional)
            ->delete(
                route(
                    'professional.questionnaires.questions.destroy',
                    [
                        $questionnaire,
                        $question,
                    ]
                )
            )
            ->assertNotFound();

        $this->assertDatabaseHas(
            'questionnaire_questions',
            [
                'id' => $question->id,
                'question_text' => 'Pregunta protegida',
            ]
        );

        $this->assertNotNull($owner);
    }

    public function test_tutor_cannot_manage_questionnaire_questions(): void
    {
        [, , $questionnaire] =
            $this->createQuestionnaire();

        $question = $questionnaire
            ->questions()
            ->create([
                'question_text' => 'Pregunta profesional',
                'question_type' =>
                    QuestionnaireQuestion::TYPE_WRITTEN,
                'is_required' => true,
                'position' => 1,
            ]);

        $tutor = User::factory()
            ->tutor()
            ->create();

        $this->actingAs($tutor)
            ->post(
                route(
                    'professional.questionnaires.questions.store',
                    $questionnaire
                ),
                [
                    'question_text' => 'Intento del tutor',
                    'question_type' =>
                        QuestionnaireQuestion::TYPE_WRITTEN,
                ]
            )
            ->assertForbidden();

        $this->actingAs($tutor)
            ->put(
                route(
                    'professional.questionnaires.questions.update',
                    [
                        $questionnaire,
                        $question,
                    ]
                ),
                [
                    'question_text' => 'Modificación',
                    'question_type' =>
                        QuestionnaireQuestion::TYPE_WRITTEN,
                ]
            )
            ->assertForbidden();

        $this->actingAs($tutor)
            ->delete(
                route(
                    'professional.questionnaires.questions.destroy',
                    [
                        $questionnaire,
                        $question,
                    ]
                )
            )
            ->assertForbidden();
    }

    /**
     * @return array{
     *     0: User,
     *     1: ProfessionalProfile,
     *     2: Questionnaire
     * }
     */

        public function test_professional_can_create_question_using_json(): void
    {
        [$professional, , $questionnaire] =
            $this->createQuestionnaire();

        $response = $this->actingAs($professional)
            ->postJson(
                route(
                    'professional.questionnaires.questions.store',
                    $questionnaire
                ),
                [
                    'question_text' => '¿Qué actividad prefieres?',
                    'question_type' => 'single_choice',
                    'is_required' => true,
                    'options' => [
                        'Lectura',
                        'Memoria',
                    ],
                ]
            );

        $response
            ->assertCreated()
            ->assertJsonPath(
                'question.question_text',
                '¿Qué actividad prefieres?'
            )
            ->assertJsonPath('question.position', 1)
            ->assertJsonPath('question.is_required', true)
            ->assertJsonCount(2, 'question.options');

        $this->assertDatabaseCount(
            'questionnaire_questions',
            1
        );
    }

    public function test_professional_can_update_question_using_json(): void
    {
        [$professional, , $questionnaire] =
            $this->createQuestionnaire();

        $question = $questionnaire->questions()->create([
            'question_text' => 'Pregunta original',
            'question_type' => 'written',
            'is_required' => true,
            'position' => 1,
        ]);

        $this->actingAs($professional)
            ->putJson(
                route(
                    'professional.questionnaires.questions.update',
                    [$questionnaire, $question]
                ),
                [
                    'question_text' => 'Pregunta modificada',
                    'revision' => $question->fresh()->editorRevision(),
                    'question_type' => 'single_choice',
                    'is_required' => false,
                    'options' => [
                        'Primera opción',
                        'Segunda opción',
                    ],
                ]
            )
            ->assertOk()
            ->assertJsonPath(
                'question.question_text',
                'Pregunta modificada'
            )
            ->assertJsonPath(
                'question.question_type',
                'single_choice'
            )
            ->assertJsonPath('question.is_required', false)
            ->assertJsonCount(2, 'question.options');

        $this->assertDatabaseHas(
            'questionnaire_questions',
            [
                'id' => $question->id,
                'question_text' => 'Pregunta modificada',
            ]
        );
    }

    public function test_professional_can_delete_question_using_json(): void
    {
        [$professional, , $questionnaire] =
            $this->createQuestionnaire();

        $question = $questionnaire->questions()->create([
            'question_text' => 'Pregunta para eliminar',
            'question_type' => 'written',
            'is_required' => true,
            'position' => 1,
        ]);

        $this->actingAs($professional)
            ->deleteJson(
                route(
                    'professional.questionnaires.questions.destroy',
                    [$questionnaire, $question]
                ),
                ['revision' => $question->fresh()->editorRevision()]
            )
            ->assertOk()
            ->assertJsonPath('question_id', $question->id);

        $this->assertDatabaseMissing(
            'questionnaire_questions',
            ['id' => $question->id]
        );
    }

    public function test_invalid_question_returns_json_validation_errors(): void
    {
        [$professional, , $questionnaire] =
            $this->createQuestionnaire();

        $this->actingAs($professional)
            ->postJson(
                route(
                    'professional.questionnaires.questions.store',
                    $questionnaire
                ),
                [
                    'question_text' => '',
                    'question_type' => 'invalid_type',
                ]
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'question_text',
                'question_type',
            ]);

        $this->assertDatabaseCount(
            'questionnaire_questions',
            0
        );
    }

    public function test_other_professional_cannot_create_question_using_json(): void
    {
        [, , $questionnaire] =
            $this->createQuestionnaire();

        [$otherProfessional] = $this->createQuestionnaire(
            email: 'builder-other@example.com',
            license: 'BUILDER-OTHER-001',
            title: 'Otro cuestionario'
        );

        $this->actingAs($otherProfessional)
            ->postJson(
                route(
                    'professional.questionnaires.questions.store',
                    $questionnaire
                ),
                [
                    'question_text' => 'Pregunta no autorizada',
                    'question_type' => 'written',
                ]
            )
            ->assertNotFound();

        $this->assertDatabaseCount(
            'questionnaire_questions',
            0
        );
    }

    public function test_guest_cannot_create_question_using_json(): void
    {
        [, , $questionnaire] =
            $this->createQuestionnaire();

        $this->postJson(
            route(
                'professional.questionnaires.questions.store',
                $questionnaire
            ),
            [
                'question_text' => 'Pregunta sin autorización',
                'question_type' => 'written',
            ]
        )->assertUnauthorized();

        $this->assertDatabaseCount(
            'questionnaire_questions',
            0
        );
    }
        public function test_professional_can_create_new_question_types(): void
    {
        [$professional, , $questionnaire] =
            $this->createQuestionnaire();

        $types = [
            'long_text',
            'dropdown',
            'image_choice',
            'linear_scale',
            'rating',
            'date',
            'time',
        ];

        foreach ($types as $index => $type) {
            $this->actingAs($professional)
                ->postJson(
                    route(
                        'professional.questionnaires.questions.store',
                        $questionnaire
                    ),
                    [
                        'question_text' => 'Pregunta de tipo '.$type,
                        'question_type' => $type,
                        'is_required' => true,
                        'options' => [
                            'Primera opción',
                            'Segunda opción',
                        ],
                    ]
                )
                ->assertCreated()
                ->assertJsonPath('question.question_type', $type)
                ->assertJsonPath('question.position', $index + 1);
        }

        $this->assertDatabaseCount(
            'questionnaire_questions',
            7
        );
    }

    public function test_dropdown_requires_two_options(): void
    {
        [$professional, , $questionnaire] =
            $this->createQuestionnaire();

        $this->actingAs($professional)
            ->postJson(
                route(
                    'professional.questionnaires.questions.store',
                    $questionnaire
                ),
                [
                    'question_text' => 'Selecciona una actividad',
                    'question_type' => 'dropdown',
                    'options' => ['Lectura'],
                ]
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('options');
    }

    public function test_linear_scale_settings_are_saved(): void
    {
        [$professional, , $questionnaire] =
            $this->createQuestionnaire();

        $this->actingAs($professional)
            ->postJson(
                route(
                    'professional.questionnaires.questions.store',
                    $questionnaire
                ),
                [
                    'question_text' => '¿Qué tan difícil fue?',
                    'question_type' => 'linear_scale',
                    'settings' => [
                        'min' => 0,
                        'max' => 10,
                        'min_label' => 'Muy fácil',
                        'max_label' => 'Muy difícil',
                    ],
                ]
            )
            ->assertCreated()
            ->assertJsonPath('question.settings.min', 0)
            ->assertJsonPath('question.settings.max', 10)
            ->assertJsonPath(
                'question.settings.min_label',
                'Muy fácil'
            )
            ->assertJsonPath(
                'question.settings.max_label',
                'Muy difícil'
            );

        $question = $questionnaire
            ->questions()
            ->firstOrFail();

        $this->assertSame(10, $question->settings['max']);
    }

    public function test_rating_settings_are_saved(): void
    {
        [$professional, , $questionnaire] =
            $this->createQuestionnaire();

        $this->actingAs($professional)
            ->postJson(
                route(
                    'professional.questionnaires.questions.store',
                    $questionnaire
                ),
                [
                    'question_text' => 'Califica la actividad',
                    'question_type' => 'rating',
                    'settings' => [
                        'stars' => 7,
                    ],
                ]
            )
            ->assertCreated()
            ->assertJsonPath('question.settings.stars', 7);
    }

    public function test_invalid_scale_settings_are_rejected(): void
    {
        [$professional, , $questionnaire] =
            $this->createQuestionnaire();

        $this->actingAs($professional)
            ->postJson(
                route(
                    'professional.questionnaires.questions.store',
                    $questionnaire
                ),
                [
                    'question_text' => 'Escala incorrecta',
                    'question_type' => 'linear_scale',
                    'settings' => [
                        'min' => -5,
                        'max' => 100,
                    ],
                ]
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'settings.min',
                'settings.max',
            ]);

        $this->assertDatabaseCount(
            'questionnaire_questions',
            0
        );
    }

    public function test_invalid_rating_settings_are_rejected(): void
    {
        [$professional, , $questionnaire] =
            $this->createQuestionnaire();

        $this->actingAs($professional)
            ->postJson(
                route(
                    'professional.questionnaires.questions.store',
                    $questionnaire
                ),
                [
                    'question_text' => 'Calificación incorrecta',
                    'question_type' => 'rating',
                    'settings' => [
                        'stars' => 20,
                    ],
                ]
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('settings.stars');
    }

    public function test_changing_question_type_clears_old_settings(): void
    {
        [$professional, , $questionnaire] =
            $this->createQuestionnaire();

        $question = $questionnaire->questions()->create([
            'question_text' => 'Calificación original',
            'question_type' => 'rating',
            'is_required' => true,
            'position' => 1,
            'settings' => [
                'stars' => 5,
            ],
        ]);

        $this->actingAs($professional)
            ->putJson(
                route(
                    'professional.questionnaires.questions.update',
                    [$questionnaire, $question]
                ),
                [
                    'question_text' => 'Describe tu experiencia',
                    'revision' => $question->fresh()->editorRevision(),
                    'question_type' => 'long_text',
                    'is_required' => true,
                ]
            )
            ->assertOk()
            ->assertJsonPath('question.question_type', 'long_text')
            ->assertJsonPath('question.settings', null);

        $this->assertNull(
            $question->fresh()->settings
        );
    }

    public function test_default_scale_and_rating_settings_are_applied(): void
    {
        [$professional, , $questionnaire] =
            $this->createQuestionnaire();

        $url = route(
            'professional.questionnaires.questions.store',
            $questionnaire
        );

        $this->actingAs($professional)
            ->postJson($url, [
                'question_text' => 'Escala predeterminada',
                'question_type' => 'linear_scale',
            ])
            ->assertCreated()
            ->assertJsonPath('question.settings.min', 1)
            ->assertJsonPath('question.settings.max', 5);

        $this->actingAs($professional)
            ->postJson($url, [
                'question_text' => 'Calificación predeterminada',
                'question_type' => 'rating',
            ])
            ->assertCreated()
            ->assertJsonPath('question.settings.stars', 5);
    }
        public function test_updating_option_text_preserves_image(): void
    {
        Storage::fake('local');

        [$professional, , $questionnaire] =
            $this->createQuestionnaire();

        $question = $questionnaire->questions()->create([
            'question_text' => 'Selecciona un animal',
            'question_type' => 'image_choice',
            'is_required' => true,
            'position' => 1,
        ]);

        $path = app(QuestionnaireImageService::class)->store(
            \Illuminate\Http\UploadedFile::fake()
                ->image('animal.jpg', 400, 300)
        );

        $first = $question->options()->create([
            'option_text' => 'Perro',
            'position' => 1,
            'image_path' => $path,
        ]);

        $second = $question->options()->create([
            'option_text' => 'Gato',
            'position' => 2,
        ]);

        $this->actingAs($professional)
            ->putJson(
                route(
                    'professional.questionnaires.questions.update',
                    [$questionnaire, $question]
                ),
                [
                    'question_text' => 'Selecciona un animal',
                    'revision' => $question->fresh()->editorRevision(),
                    'question_type' => 'image_choice',
                    'is_required' => true,
                    'options' => ['Perro pequeño', 'Gato'],
                    'option_ids' => [$first->id, $second->id],
                ]
            )
            ->assertOk();

        $this->assertSame(
            'Perro pequeño',
            $first->fresh()->option_text
        );

        $this->assertSame(
            $path,
            $first->fresh()->image_path
        );

        Storage::disk('local')->assertExists($path);

        $this->assertDatabaseCount('question_options', 2);
    }

    public function test_existing_options_can_be_reordered(): void
    {
        [$professional, , $questionnaire] =
            $this->createQuestionnaire();

        $question = $questionnaire->questions()->create([
            'question_text' => 'Selecciona una opción',
            'question_type' => 'single_choice',
            'position' => 1,
        ]);

        $first = $question->options()->create([
            'option_text' => 'Lectura',
            'position' => 1,
        ]);

        $second = $question->options()->create([
            'option_text' => 'Memoria',
            'position' => 2,
        ]);

        $this->actingAs($professional)
            ->putJson(
                route(
                    'professional.questionnaires.questions.update',
                    [$questionnaire, $question]
                ),
                [
                    'question_text' => 'Selecciona una opción',
                    'question_type' => 'single_choice',
                    'options' => ['Memoria', 'Lectura'],
                    'revision' => $question->fresh()->editorRevision(),
                    'option_ids' => [$second->id, $first->id],
                ]
            )
            ->assertOk();

        $this->assertSame(2, $first->fresh()->position);
        $this->assertSame(1, $second->fresh()->position);

        $this->assertDatabaseCount('question_options', 2);
    }

    public function test_existing_and_new_options_can_be_saved_together(): void
    {
        [$professional, , $questionnaire] =
            $this->createQuestionnaire();

        $question = $questionnaire->questions()->create([
            'question_text' => 'Selecciona una actividad',
            'question_type' => 'multiple_choice',
            'position' => 1,
        ]);

        $first = $question->options()->create([
            'option_text' => 'Lectura',
            'position' => 1,
        ]);

        $second = $question->options()->create([
            'option_text' => 'Memoria',
            'position' => 2,
        ]);

        $this->actingAs($professional)
            ->putJson(
                route(
                    'professional.questionnaires.questions.update',
                    [$questionnaire, $question]
                ),
                [
                    'question_text' => 'Selecciona una actividad',
                    'revision' => $question->fresh()->editorRevision(),
                    'question_type' => 'multiple_choice',
                    'options' => [
                        'Lectura',
                        'Memoria',
                        'Dibujo',
                    ],
                    'option_ids' => [
                        $first->id,
                        $second->id,
                        null,
                    ],
                ]
            )
            ->assertOk()
            ->assertJsonCount(3, 'question.options');

        $this->assertDatabaseHas('question_options', [
            'id' => $first->id,
            'option_text' => 'Lectura',
        ]);

        $this->assertDatabaseHas('question_options', [
            'id' => $second->id,
            'option_text' => 'Memoria',
        ]);

        $this->assertDatabaseHas('question_options', [
            'questionnaire_question_id' => $question->id,
            'option_text' => 'Dibujo',
            'position' => 3,
        ]);
    }

    public function test_option_from_another_question_is_rejected(): void
    {
        [$professional, , $questionnaire] =
            $this->createQuestionnaire();

        $firstQuestion = $questionnaire->questions()->create([
            'question_text' => 'Primera pregunta',
            'question_type' => 'single_choice',
            'position' => 1,
        ]);

        $secondQuestion = $questionnaire->questions()->create([
            'question_text' => 'Segunda pregunta',
            'question_type' => 'single_choice',
            'position' => 2,
        ]);

        $foreignOption = $secondQuestion->options()->create([
            'option_text' => 'Opción protegida',
            'position' => 1,
        ]);

        $this->actingAs($professional)
            ->putJson(
                route(
                    'professional.questionnaires.questions.update',
                    [$questionnaire, $firstQuestion]
                ),
                [
                    'question_text' => 'Intento de modificación',
                    'question_type' => 'single_choice',
                    'options' => ['Primera', 'Segunda'],
                    'option_ids' => [$foreignOption->id, null],
                    'revision' => $firstQuestion->fresh()->editorRevision(),
                ]
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('option_ids');

        $this->assertSame(
            'Opción protegida',
            $foreignOption->fresh()->option_text
        );

        $this->assertSame(
            'Primera pregunta',
            $firstQuestion->fresh()->question_text
        );
    }

    public function test_removed_option_is_deleted(): void
    {
        [$professional, , $questionnaire] =
            $this->createQuestionnaire();

        $question = $questionnaire->questions()->create([
            'question_text' => 'Selecciona una opción',
            'question_type' => 'single_choice',
            'position' => 1,
        ]);

        $first = $question->options()->create([
            'option_text' => 'Primera',
            'position' => 1,
        ]);

        $second = $question->options()->create([
            'option_text' => 'Segunda',
            'position' => 2,
        ]);

        $third = $question->options()->create([
            'option_text' => 'Tercera',
            'position' => 3,
        ]);

        $this->actingAs($professional)
            ->putJson(
                route(
                    'professional.questionnaires.questions.update',
                    [$questionnaire, $question]
                ),
                [
                    'question_text' => 'Selecciona una opción',
                    'question_type' => 'single_choice',
                    'options' => ['Primera', 'Segunda'],
                    'option_ids' => [$first->id, $second->id],
                    'revision' => $question->fresh()->editorRevision(),
                ]
            )
            ->assertOk();

        $this->assertDatabaseMissing('question_options', [
            'id' => $third->id,
        ]);

        $this->assertDatabaseCount('question_options', 2);
    }
    private function createQuestionnaire(
        string $email = 'profesional@example.com',
        string $license = 'PSP-PREGUNTAS-001',
        string $title = 'Cuestionario de prueba'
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

        $questionnaire = $profile
            ->questionnaires()
            ->create([
                'title' => $title,
                'description' =>
                    'Descripción del cuestionario.',
                'instructions' =>
                    'Responde todas las preguntas.',
                'is_active' => true,
            ]);

        return [
            $user,
            $profile,
            $questionnaire,
        ];
    }
}
