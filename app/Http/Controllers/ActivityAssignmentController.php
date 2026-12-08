<?php

namespace App\Http\Controllers;

use App\Models\ActivityAssignment;
use App\Models\EducationalGameAttempt;
use App\Services\EducationalLevels;
use App\Services\ActivityCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ActivityAssignmentController extends Controller
{
    public function index(Request $request, int $childProfile): Response
    {
        abort_unless($request->user()->isTutor(), 403);
        abort_unless(ActivityAssignment::available(), 404);
        $profile = $request->user()->childProfiles()->findOrFail($childProfile);
        $assignments = ActivityAssignment::query()->where('child_profile_id', $profile->id)->consented()
            ->whereNull('withdrawn_at')->latest('id')->paginate(15);
        $activities = ActivityCatalog::ITEMS;
        return response()->view('activities-assigned', compact('profile', 'assignments', 'activities'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, int $childProfile): RedirectResponse
    {
        $professional = $this->professionalId($request);
        $payload = $request->validate([
            'activity_code' => ['required', 'string', Rule::in(array_keys(ActivityCatalog::ITEMS))],
            'instructions' => ['nullable', 'string', 'max:500'],
            'target_level' => ['nullable', 'integer', 'min:1', 'max:'.EducationalLevels::MAX_LEVEL],
        ]);
        abort_if(isset($payload['target_level']) && !EducationalGameAttempt::available(), 422);
        if (!isset($payload['target_level']) && !ActivityCatalog::usesLegacyRoute($payload['activity_code'])) {
            throw \Illuminate\Validation\ValidationException::withMessages(['target_level' => 'Selecciona un nivel para esta actividad.']);
        }
        if (!isset($payload['target_level'])) {
            unset($payload['target_level']);
        }
        abort_unless((bool) (ActivityCatalog::settings()->get($payload['activity_code'])?->enabled ?? true), 409, 'La actividad está en pausa.');
        $created = DB::transaction(function () use ($professional, $childProfile, $payload): bool {
            ActivityAssignment::ensureConsent($professional, $childProfile, true);
            $ongoing = ActivityAssignment::query()->where('professional_profile_id', $professional)->where('child_profile_id', $childProfile)
                ->where('activity_code', $payload['activity_code'])->whereNull('withdrawn_at')->whereNull('completed_at');
            if ($ongoing->exists()) return false;
            ActivityAssignment::create($payload + ['professional_profile_id' => $professional, 'child_profile_id' => $childProfile]);
            return true;
        });
        return redirect()->route('professional.child-profiles.progress', $childProfile)
            ->with('success', $created ? 'Actividad asignada.' : 'Ya hay una asignación pendiente para esta actividad.');
    }

    public function withdraw(Request $request, int $childProfile, int $assignment): RedirectResponse
    {
        $professional = $this->professionalId($request);
        DB::transaction(function () use ($professional, $childProfile, $assignment): void {
            ActivityAssignment::ensureConsent($professional, $childProfile, true);
            $record = ActivityAssignment::query()->where('professional_profile_id', $professional)
                ->where('child_profile_id', $childProfile)->lockForUpdate()->findOrFail($assignment);
            abort_if($record->wasCompleted(), 409);
            if (!$record->withdrawn_at) $record->update(['withdrawn_at' => now()]);
        });
        return redirect()->route('professional.child-profiles.progress', $childProfile)->with('success', 'Actividad retirada.');
    }

    private function professionalId(Request $request): int
    {
        abort_unless($request->user()->isProfessional(), 403);
        abort_unless(ActivityAssignment::available(), 404);
        return $request->user()->professionalProfile()->firstOrFail()->id;
    }
}
