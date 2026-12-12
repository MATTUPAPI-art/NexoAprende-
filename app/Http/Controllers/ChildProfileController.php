<?php

namespace App\Http\Controllers;

use App\Models\ChildProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\ActivityAssignment;
use App\Models\ProfessionalConsent;
use App\Models\QuestionnaireAssignment;
use App\Services\ActivityCatalog;
use App\Services\DashboardPreferences;
use App\Services\DashboardSearch;
use App\Services\StudentExperience;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ChildProfileController extends Controller
{
    /**
     * Panel correspondiente al usuario autenticado.
     */
    public function index(
        Request $request
    ): View|RedirectResponse {
        if ($request->user()->isAdministrator()) {
            return redirect()->route('admin.dashboard');
        }
        if ($request->user()->isProfessional()) {
            return redirect()
                ->route('professional.dashboard');
        }

        $this->ensureTutor($request);

        $profiles = $request->user()
            ->childProfiles()
            ->latest()
            ->get();

        $questionnaireResponsesAvailable = \App\Models\QuestionnaireAssignment::responsesAvailable();
        $activityAssignmentsAvailable = ActivityAssignment::available();
        $pendingActivities = $activityAssignmentsAvailable
            ? ActivityAssignment::query()->whereIn('child_profile_id', $profiles->modelKeys())->consented()
                ->whereNull('completed_at')->whereNull('withdrawn_at')->selectRaw('child_profile_id, count(*) as pending')
                ->groupBy('child_profile_id')->pluck('pending', 'child_profile_id')
            : collect();
        $pendingQuestionnaires = $questionnaireResponsesAvailable
            ? QuestionnaireAssignment::query()->whereIn('child_profile_id', $profiles->modelKeys())
                ->whereNotNull('questionnaire_version_id')->whereNull('completed_at')
                ->whereExists(function ($pivot) {
                    $pivot->selectRaw('1')->from('child_profile_professional')
                        ->join('questionnaires', 'questionnaires.professional_profile_id', '=', 'child_profile_professional.professional_profile_id')
                        ->whereColumn('child_profile_professional.child_profile_id', 'questionnaire_assignments.child_profile_id')
                        ->whereColumn('questionnaires.id', 'questionnaire_assignments.questionnaire_id');
                    ProfessionalConsent::restrict($pivot, 'allow_questionnaires');
                })
                ->selectRaw('child_profile_id, count(*) as pending')->groupBy('child_profile_id')->pluck('pending', 'child_profile_id')
            : collect();
        $routinesAvailable = ChildProfile::supportsRoutines();
        $totalProfiles = $profiles->count();
        $filters = DashboardSearch::filters($request);
        $profiles = DashboardSearch::apply($profiles, $filters);
        $avatars = DashboardPreferences::studentAvatarOverrides($profiles->modelKeys());

        return view('dashboard', compact('profiles', 'questionnaireResponsesAvailable', 'activityAssignmentsAvailable',
            'pendingActivities', 'pendingQuestionnaires', 'routinesAvailable', 'totalProfiles', 'filters', 'avatars'));
    }

    public function routine(Request $request, int $childProfile): View
    {
        $profile = $this->ownedProfile($request, $childProfile);
        abort_unless(ChildProfile::supportsRoutines(), 404);
        $catalog = ActivityCatalog::ITEMS;
        $completed = StudentExperience::completedRoutine($profile);

        return view('child-profiles.routine', compact('profile', 'catalog', 'completed'));
    }

    public function updateRoutine(Request $request, int $childProfile): RedirectResponse
    {
        $profile = $this->ownedProfile($request, $childProfile);
        abort_unless(ChildProfile::supportsRoutines(), 404);
        $input = $request->validate([
            'action' => ['required', 'in:save,clear'],
            'activity' => ['exclude_unless:action,save', 'required', Rule::in(array_keys(ActivityCatalog::ITEMS))],
            'weekly_target' => ['exclude_unless:action,save', 'required', 'integer', 'min:1', 'max:7'],
        ]);
        $profile->newQuery()->whereKey($profile->id)->where('user_id', $request->user()->id)->update([
            'routine_activity' => $input['activity'] ?? null,
            'routine_weekly_target' => $input['weekly_target'] ?? null,
        ]);

        return redirect()->route('child-profiles.routine', $profile)->with('success', 'Rutina actualizada.');
    }

    /**
     * Formulario para crear un perfil.
     */
    public function create(Request $request): View
    {
        $this->ensureTutor($request);

        return view('child-profiles.create');
    }

    /**
     * Guardar un perfil.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->ensureTutor($request);

        $validated = $this->validateProfile($request);

        $request->user()
            ->childProfiles()
            ->create($validated);

        return redirect()
            ->route('dashboard')
            ->with(
                'success',
                'Perfil creado correctamente.'
            );
    }

    /**
     * Mostrar el formulario de edición.
     */
    public function edit(
        Request $request,
        int $childProfile
    ): View {
        $profile = $this->ownedProfile(
            $request,
            $childProfile
        );

        return view('child-profiles.edit', [
            'childProfile' => $profile,
        ]);
    }

    /**
     * Actualizar el perfil.
     */
    public function update(
        Request $request,
        int $childProfile
    ): RedirectResponse {
        $profile = $this->ownedProfile(
            $request,
            $childProfile
        );

        $data = $this->validateProfile($request);
        DB::transaction(function () use ($request, $profile, $data): void {
            $locked = ChildProfile::lockOwned($profile->id, $request->user()->id);
            if ($locked->autonomous_at) {
                unset($data['age']);
            }
            $locked->update($data);
        });

        return redirect()
            ->route('dashboard')
            ->with(
                'success',
                'Perfil actualizado correctamente.'
            );
    }

    /**
     * Mostrar la confirmación para eliminar.
     */
    public function confirmDestroy(
        Request $request,
        int $childProfile
    ): View {
        $profile = $this->ownedProfile(
            $request,
            $childProfile
        );

        return view('child-profiles.delete', [
            'childProfile' => $profile,
        ]);
    }

    /**
     * Eliminar el perfil después de validar la contraseña.
     */
    public function destroy(
        Request $request,
        int $childProfile
    ): RedirectResponse {
        $profile = $this->ownedProfile(
            $request,
            $childProfile
        );

        $request->validate([
            'password' => [
                'required',
                'string',
                'current_password',
            ],
        ], [
            'password.required' => (
                'Debes ingresar tu contraseña.'
            ),
            'password.current_password' => (
                'La contraseña ingresada no es correcta.'
            ),
        ]);

        $profileName = $profile->name;

        DB::transaction(fn () => ChildProfile::lockOwned($profile->id, $request->user()->id)->delete());

        return redirect()
            ->route('dashboard')
            ->with(
                'success',
                "El perfil de {$profileName} fue eliminado."
            );
    }

    /**
     * Abrir la actividad de atención.
     */
    public function activity(
        Request $request,
        int $childProfile
    ): View {
        $profile = $this->ownedProfile(
            $request,
            $childProfile
        );

        return view('demo-atencion', [
            'childProfile' => $profile,
            'activityAssignmentId' => $this->activityAssignment($request, $profile->id, 'attention-dogs'),
        ]);
    }

    /**
     * Abrir la actividad de memoria.
     */
    public function memoryActivity(
        Request $request,
        int $childProfile
    ): View {
        $profile = $this->ownedProfile(
            $request,
            $childProfile
        );

        return view('demo-memoria', [
            'childProfile' => $profile,
            'activityAssignmentId' => $this->activityAssignment($request, $profile->id, 'memory-pairs'),
        ]);
    }

    /**
     * Abrir la actividad de lectura.
     */
    public function readingActivity(
        Request $request,
        int $childProfile
    ): View {
        $profile = $this->ownedProfile(
            $request,
            $childProfile
        );

        return view('demo-lectura', [
            'childProfile' => $profile,
            'activityAssignmentId' => $this->activityAssignment($request, $profile->id, 'reading-story'),
        ]);
    }

    private function activityAssignment(Request $request, int $profileId, string $code): ?int
    {
        if (!$request->has('assignment')) return null;
        abort_unless(ActivityAssignment::available(), 404);
        $data = $request->validate(['assignment' => ['required', 'integer', 'min:1']]);
        return ActivityAssignment::query()->where('child_profile_id', $profileId)->where('activity_code', $code)->consented()
            ->whereNull('withdrawn_at')->whereNull('completed_at')->findOrFail($data['assignment'])->id;
    }

    /**
     * Validar los datos editables del perfil.
     *
     * @return array{name: string, age: int}
     */
    private function validateProfile(Request $request): array
    {
        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:60',
            ],
            'age' => [
                'required',
                'integer',
                'min:5',
                'max:18',
            ],
        ]);
    }

    /**
     * Obtener un perfil propiedad del tutor autenticado.
     */
    private function ownedProfile(
        Request $request,
        int $childProfile
    ): ChildProfile {
        $this->ensureTutor($request);

        return $request->user()
            ->childProfiles()
            ->findOrFail($childProfile);
    }

    /**
     * Permitir estas acciones únicamente a tutores.
     */
    private function ensureTutor(Request $request): void
    {
        abort_unless(
            $request->user()->isTutor(),
            403
        );
    }
}
