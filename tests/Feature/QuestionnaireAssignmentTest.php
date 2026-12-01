<?php

namespace Tests\Feature;

use App\Models\ProfessionalProfile;
use App\Models\Questionnaire;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAssignedPublication;
use Tests\TestCase;

class QuestionnaireAssignmentTest extends TestCase
{
    use RefreshDatabase;
    use CreatesAssignedPublication;

    private function createScenario(): array
    {
        $tutor = User::factory()->tutor()->create();

        $child = $tutor->childProfiles()->create([
            'name' => 'Perfil de prueba',
            'age' => 10,
        ]);

        $professional = User::factory()
            ->professional()
            ->create();

        $profile = $professional->professionalProfile()->create([
            'specialty' => 'Psicopedagogía',
            'license_number' => 'PSP-TEST-001',
            'years_experience' => 5,
            'biography' => 'Perfil profesional de prueba.',
        ]);

        $questionnaire = $profile->questionnaires()->create([
            'title' => 'Hábitos de estudio',
            'description' => 'Cuestionario educativo.',
            'instructions' => 'Responde con tranquilidad.',
            'is_active' => true,
        ]);

        $child->professionals()->attach($profile->id);
        $this->createAssignedPublication($questionnaire);

        return [
            $tutor,
            $child,
            $professional,
            $profile,
            $questionnaire,
        ];
    }

    public function test_guest_cannot_assign_questionnaire(): void
    {
        [, $child, , , $questionnaire] = $this->createScenario();

        $this->post(
            route(
                'professional.questionnaires.assignments.store',
                $questionnaire
            ),
            ['child_profile_id' => $child->id]
        )->assertRedirect(route('login'));

        $this->assertDatabaseCount('questionnaire_assignments', 0);
    }

    public function test_assignment_rejects_a_form_from_an_older_publication(): void
    {
        [, $child, $professional, , $questionnaire] = $this->createScenario();
        $old = $questionnaire->latestPublication();
        $new = $questionnaire->versions()->create(array_replace($old->getAttributes(), [
            'number' => 2, 'snapshot' => ['title' => 'Segunda versión', 'questions' => []], 'image_paths' => [],
        ]));
        $url = route('professional.questionnaires.assignments.store', $questionnaire);
        $this->actingAs($professional)->postJson($url, [
            'child_profile_id' => $child->id, 'publication_revision' => $questionnaire->publicationRevision($old),
        ])->assertConflict();
        $this->post($url, ['child_profile_id' => $child->id])->assertConflict();
        $this->assertDatabaseCount('questionnaire_assignments', 0);
        $this->post($url, [
            'child_profile_id' => $child->id, 'publication_revision' => $questionnaire->publicationRevision($new),
        ])->assertSessionHasNoErrors();
        $this->assertSame($new->id, $questionnaire->assignments()->sole()->questionnaire_version_id);
    }

    public function test_management_identifies_a_private_publication_and_how_to_make_it_assignable(): void
    {
        [, , $professional, , $questionnaire] = $this->createScenario();
        $old = $questionnaire->latestPublication();
        $questionnaire->versions()->create(array_replace($old->getAttributes(), [
            'number' => 2, 'audience' => 'private', 'snapshot' => ['title' => 'Versión privada', 'questions' => []], 'image_paths' => [],
        ]));
        $this->actingAs($professional)->get(route('professional.questionnaires.edit', $questionnaire))
            ->assertOk()->assertSee('La versión vigente tiene audiencia privada.')
            ->assertSee('Abrir configuración de publicación');
    }

    public function test_professional_can_assign_questionnaire(): void
    {
        [, $child, $professional, , $questionnaire] =
            $this->createScenario();

        $this->actingAs($professional)
            ->post(
                route(
                    'professional.questionnaires.assignments.store',
                    $questionnaire
                ),
                [
                    'child_profile_id' => $child->id,
                    'publication_revision' => $questionnaire->publicationRevision($questionnaire->latestPublication()),
                ]
            )
            ->assertSessionHasNoErrors()
            ->assertRedirect(
                route(
                    'professional.questionnaires.edit',
                    $questionnaire
                )
            );

        $this->assertDatabaseHas('questionnaire_assignments', [
            'questionnaire_id' => $questionnaire->id,
            'child_profile_id' => $child->id,
            'completed_at' => null,
        ]);
    }

    public function test_tutor_cannot_assign_questionnaire(): void
    {
        [$tutor, $child, , , $questionnaire] =
            $this->createScenario();

        $this->actingAs($tutor)
            ->post(
                route(
                    'professional.questionnaires.assignments.store',
                    $questionnaire
                ),
                ['child_profile_id' => $child->id]
            )
            ->assertForbidden();

        $this->assertDatabaseCount('questionnaire_assignments', 0);
    }

    public function test_professional_cannot_assign_to_unauthorized_child(): void
    {
        [, $child, $professional, $profile, $questionnaire] =
            $this->createScenario();

        $child->professionals()->detach($profile->id);

        $this->actingAs($professional)
            ->post(
                route(
                    'professional.questionnaires.assignments.store',
                    $questionnaire
                ),
                ['child_profile_id' => $child->id]
            )
            ->assertNotFound();

        $this->assertDatabaseCount('questionnaire_assignments', 0);
    }

    public function test_professional_cannot_duplicate_assignment(): void
    {
        [, $child, $professional, , $questionnaire] =
            $this->createScenario();

        $questionnaire->assignments()->create([
            'child_profile_id' => $child->id,
            'assigned_at' => now(),
        ]);

        $this->actingAs($professional)
            ->post(
                route(
                    'professional.questionnaires.assignments.store',
                    $questionnaire
                ),
                ['child_profile_id' => $child->id]
            )
            ->assertSessionHasErrors('child_profile_id');

        $this->assertDatabaseCount('questionnaire_assignments', 1);
    }

    public function test_professional_can_remove_pending_assignment(): void
    {
        [, $child, $professional, , $questionnaire] =
            $this->createScenario();

        $assignment = $questionnaire->assignments()->create([
            'child_profile_id' => $child->id,
            'assigned_at' => now(),
        ]);

        $this->actingAs($professional)
            ->delete(
                route(
                    'professional.questionnaires.assignments.destroy',
                    [$questionnaire, $assignment]
                )
            )
            ->assertSessionHasNoErrors()
            ->assertRedirect(
                route(
                    'professional.questionnaires.edit',
                    $questionnaire
                )
            );

        $this->assertDatabaseMissing('questionnaire_assignments', [
            'id' => $assignment->id,
        ]);
    }

    public function test_professional_cannot_remove_completed_assignment(): void
    {
        [, $child, $professional, , $questionnaire] =
            $this->createScenario();

        $assignment = $questionnaire->assignments()->create([
            'child_profile_id' => $child->id,
            'assigned_at' => now(),
            'completed_at' => now(),
        ]);

        $this->actingAs($professional)
            ->delete(
                route(
                    'professional.questionnaires.assignments.destroy',
                    [$questionnaire, $assignment]
                )
            )
            ->assertSessionHasErrors('assignment');

        $this->assertDatabaseHas('questionnaire_assignments', [
            'id' => $assignment->id,
        ]);
    }

    public function test_professional_cannot_assign_another_professionals_questionnaire(): void
    {
        [, $child, $professional] = $this->createScenario();

        $otherProfessional = User::factory()
            ->professional()
            ->create();

        $otherProfile = $otherProfessional
            ->professionalProfile()
            ->create([
                'specialty' => 'Psicología',
                'license_number' => 'PSP-TEST-002',
                'years_experience' => 3,
                'biography' => 'Segundo profesional de prueba.',
            ]);

        $otherQuestionnaire = $otherProfile
            ->questionnaires()
            ->create([
                'title' => 'Cuestionario ajeno',
                'is_active' => true,
            ]);

        $this->actingAs($professional)
            ->post(
                route(
                    'professional.questionnaires.assignments.store',
                    $otherQuestionnaire
                ),
                ['child_profile_id' => $child->id]
            )
            ->assertNotFound();

        $this->assertDatabaseCount('questionnaire_assignments', 0);
    }


    public function test_professional_only_sees_authorized_children(): void
    {
        [$tutor, $child, $professional, , $questionnaire] =
            $this->createScenario();

        $unauthorizedChild = $tutor->childProfiles()->create([
            'name' => 'Perfil privado no autorizado',
            'age' => 12,
        ]);

        $this->actingAs($professional)
            ->get(route(
                'professional.questionnaires.edit',
                $questionnaire
            ))
            ->assertOk()
            ->assertSee($child->name)
            ->assertDontSee($unauthorizedChild->name)
            ->assertSee('Asignar cuestionario');
    }

    public function test_assigned_child_is_not_available_for_duplicate_assignment(): void
    {
        [, $child, $professional, , $questionnaire] =
            $this->createScenario();

        $questionnaire->assignments()->create([
            'child_profile_id' => $child->id,
            'assigned_at' => now(),
        ]);

        $this->actingAs($professional)
            ->get(route(
                'professional.questionnaires.edit',
                $questionnaire
            ))
            ->assertOk()
            ->assertViewHas(
                'availableChildren',
                fn ($children) => $children->isEmpty()
            )
            ->assertSee($child->name)
            ->assertSee('Pendiente')
            ->assertSee('Retirar asignación');
    }

    public function test_revoked_child_is_hidden_from_questionnaire_assignments(): void
    {
        [, $child, $professional, $profile, $questionnaire] =
            $this->createScenario();

        $questionnaire->assignments()->create([
            'child_profile_id' => $child->id,
            'assigned_at' => now(),
        ]);

        $child->professionals()->detach($profile->id);

        $this->actingAs($professional)
            ->get(route(
                'professional.questionnaires.edit',
                $questionnaire
            ))
            ->assertOk()
            ->assertDontSee($child->name)
            ->assertViewHas(
                'availableChildren',
                fn ($children) => $children->isEmpty()
            )
            ->assertViewHas(
                'questionnaire',
                fn ($item) => $item->assignments->isEmpty()
            );
    }
        public function test_professional_cannot_assign_inactive_questionnaire(): void
    {
        [, $child, $professional, , $questionnaire] =
            $this->createScenario();

        $questionnaire->update([
            'is_active' => false,
        ]);

        $this->actingAs($professional)
            ->post(
                route(
                    'professional.questionnaires.assignments.store',
                    $questionnaire
                ),
                ['child_profile_id' => $child->id]
            )
            ->assertSessionHasErrors('child_profile_id');

        $this->assertDatabaseCount(
            'questionnaire_assignments',
            0
        );
    }

    public function test_professional_cannot_remove_assignment_after_access_revoked(): void
    {
        [, $child, $professional, $profile, $questionnaire] =
            $this->createScenario();

        $assignment = $questionnaire->assignments()->create([
            'child_profile_id' => $child->id,
            'assigned_at' => now(),
        ]);

        $child->professionals()->detach($profile->id);

        $this->actingAs($professional)
            ->delete(
                route(
                    'professional.questionnaires.assignments.destroy',
                    [$questionnaire, $assignment]
                )
            )
            ->assertNotFound();

        $this->assertDatabaseHas('questionnaire_assignments', [
            'id' => $assignment->id,
        ]);
    }

    public function test_professional_cannot_remove_assignment_from_another_questionnaire(): void
    {
        [, $child, $professional, $profile, $questionnaire] =
            $this->createScenario();

        $otherQuestionnaire = $profile->questionnaires()->create([
            'title' => 'Segundo cuestionario',
            'is_active' => true,
        ]);

        $assignment = $otherQuestionnaire->assignments()->create([
            'child_profile_id' => $child->id,
            'assigned_at' => now(),
        ]);

        $this->actingAs($professional)
            ->delete(
                route(
                    'professional.questionnaires.assignments.destroy',
                    [$questionnaire, $assignment]
                )
            )
            ->assertNotFound();

        $this->assertDatabaseHas('questionnaire_assignments', [
            'id' => $assignment->id,
        ]);
    }
        }

