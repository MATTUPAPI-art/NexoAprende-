<?php

namespace App\Http\Controllers;

use App\Models\ProfessionalProfile;
use App\Models\QuestionnaireAssignment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
if (!$questionnaire->is_active) {
    throw ValidationException::withMessages([
        'child_profile_id' => 'No puedes asignar un cuestionario inactivo.',
    ]);
}
        $validated = $request->validate([
            'child_profile_id' => [
                'required',
                'integer',
            ],
        ]);

        $childProfile = $professional
            ->childProfiles()
            ->findOrFail(
                $validated['child_profile_id']
            );

        $alreadyAssigned = $questionnaire
            ->assignments()
            ->where(
                'child_profile_id',
                $childProfile->id
            )
            ->exists();

        if ($alreadyAssigned) {
            throw ValidationException::withMessages([
                'child_profile_id' => (
                    'Este cuestionario ya fue asignado '
                    .'a ese perfil infantil.'
                ),
            ]);
        }

        $questionnaire->assignments()->create([
            'child_profile_id' => $childProfile->id,
            'assigned_at' => now(),
        ]);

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

        $assignment = $questionnaire
    ->assignments()
    ->whereIn(
        'child_profile_id',
        $professional->childProfiles()->select('child_profiles.id')
    )
    ->findOrFail($assignment);

        if ($assignment->isCompleted()) {
            throw ValidationException::withMessages([
                'assignment' => (
                    'No se puede retirar una asignación '
                    .'que ya fue completada.'
                ),
            ]);
        }

        $assignment->delete();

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
