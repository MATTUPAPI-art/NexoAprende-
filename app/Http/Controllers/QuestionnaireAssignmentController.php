<?php

namespace App\Http\Controllers;

use App\Models\ProfessionalProfile;
use App\Models\Questionnaire;
use App\Models\QuestionnaireAssignment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuestionnaireAssignmentController extends Controller
{
    /**
     * Asignar un cuestionario a un perfil autorizado.
     */
    public function store(
        Request $request,
        int $questionnaire
    ): RedirectResponse {
        $professional = $this->professional($request);

        $questionnaire = $professional
            ->questionnaires()
            ->findOrFail($questionnaire);
        $validated = $request->validate([
            'child_profile_id' => [
                'required',
                'integer',
            ],
        ]);

        DB::transaction(function () use ($questionnaire, $professional, $validated): void {
            $lockedQuestionnaire = $questionnaire->lockForMutation();

            if (!$lockedQuestionnaire->is_active) {
                throw ValidationException::withMessages([
                    'child_profile_id' => 'No puedes asignar un cuestionario inactivo.',
                ]);
            }

            $childId = $validated['child_profile_id'];
            $this->lockAuthorization($professional, $childId);

            if ($lockedQuestionnaire->assignments()->where('child_profile_id', $childId)->exists()) {
                throw ValidationException::withMessages([
                    'child_profile_id' => 'Este cuestionario ya fue asignado a ese perfil infantil.',
                ]);
            }

            $attributes = [
                'child_profile_id' => $childId,
                'assigned_at' => now(),
            ];
            if (Questionnaire::versioningAvailable()) {
                $version = $lockedQuestionnaire->latestPublication();
                if ($lockedQuestionnaire->archived_at || $version?->audience !== Questionnaire::VISIBILITY_ASSIGNED) {
                    throw ValidationException::withMessages([
                        'child_profile_id' => 'Publica una versión para audiencia asignada antes de crear nuevas asignaciones.',
                    ]);
                }
                $attributes['questionnaire_version_id'] = $version->id;
            }

            $lockedQuestionnaire->assignments()->create($attributes);
        });

        return redirect()
            ->route(
                'professional.questionnaires.edit',
                $questionnaire
            )
            ->with(
                'success',
                'Cuestionario asignado correctamente.'
            );
    }

    /**
     * Retirar una asignación pendiente.
     */
    public function destroy(
        Request $request,
        int $questionnaire,
        int $assignment
    ): RedirectResponse {
        $professional = $this->professional($request);

        $questionnaire = $professional
            ->questionnaires()
            ->findOrFail($questionnaire);

        DB::transaction(function () use ($questionnaire, $professional, $assignment): void {
            $lockedQuestionnaire = $questionnaire->lockForMutation();
            $assignment = $lockedQuestionnaire->assignments()->findOrFail($assignment);
            $this->lockAuthorization($professional, $assignment->child_profile_id);

            if ($assignment->isCompleted()) {
                throw ValidationException::withMessages([
                    'assignment' => 'No se puede retirar una asignación que ya fue completada.',
                ]);
            }

            $assignment->delete();
        });

        return redirect()
            ->route(
                'professional.questionnaires.edit',
                $questionnaire
            )
            ->with(
                'success',
                'Asignación retirada correctamente.'
            );
    }

    private function lockAuthorization(ProfessionalProfile $professional, int $childId): void
    {
        $authorization = DB::table('child_profile_professional')
            ->where('professional_profile_id', $professional->id)
            ->where('child_profile_id', $childId)
            ->lockForUpdate()
            ->first();

        abort_if($authorization === null, 404);
    }

    /**
     * Obtener el perfil profesional autenticado.
     */
    private function professional(
        Request $request
    ): ProfessionalProfile {
        abort_unless(
            $request->user()->isProfessional(),
            403
        );

        return $request->user()
            ->professionalProfile()
            ->firstOrFail();
    }
}
