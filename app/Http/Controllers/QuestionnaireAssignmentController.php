<?php

namespace App\Http\Controllers;

use App\Models\ProfessionalProfile;
use App\Models\ProfessionalConsent;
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
            'publication_revision' => ['sometimes', 'required', 'string', 'regex:/^[a-f0-9]{64}$/D'],
        ]);

        DB::transaction(function () use ($questionnaire, $professional, $validated): void {
            $lockedQuestionnaire = $questionnaire->lockForMutation();

            $childId = $validated['child_profile_id'];
            $this->lockAuthorization($professional, $childId);
            $versioning = Questionnaire::versioningAvailable();
            $version = $versioning ? $lockedQuestionnaire->latestPublication() : null;
            if ($versioning && isset($validated['publication_revision'])) {
                abort_unless(
                    hash_equals($lockedQuestionnaire->publicationRevision($version), $validated['publication_revision']),
                    409, 'La publicación cambió. Vuelve a abrir Asignaciones y confirma la versión vigente.',
                );
            }
            if ($reason = $lockedQuestionnaire->assignmentBlockReason($version, $versioning)) {
                throw ValidationException::withMessages(['child_profile_id' => $reason]);
            }

            if ($lockedQuestionnaire->assignments()->where('child_profile_id', $childId)->exists()) {
                throw ValidationException::withMessages([
                    'child_profile_id' => 'Este cuestionario ya fue asignado a ese perfil infantil.',
                ]);
            }
            abort_if(
                $versioning && !isset($validated['publication_revision']),
                409, 'Vuelve a abrir Asignaciones para confirmar la versión que vas a asignar.',
            );

            $attributes = [
                'child_profile_id' => $childId,
                'assigned_at' => now(),
            ];
            if ($version) {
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
            ->where('child_profile_id', $childId);
        ProfessionalConsent::restrict($authorization, 'allow_questionnaires');

        abort_unless($authorization->lockForUpdate()->first(), 404);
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
