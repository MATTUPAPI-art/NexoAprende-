<?php

namespace App\Http\Controllers;

use App\Models\ChildProfile;
use App\Models\ActivityAssignment;
use App\Services\ActivityCatalog;
use App\Services\ProgressInsights;
use App\Services\EducationalTracking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;

class ActivityResultController extends Controller
{
    /**
     * Historial de un perfil perteneciente al tutor.
     */
   public function index(
    Request $request,
    int $childProfile,
    ProgressInsights $progressInsights,
    EducationalTracking $tracking
): View {
    abort_unless(
        $request->user()->isTutor(),
        403
    );

    $profile = $request->user()
        ->childProfiles()
        ->findOrFail($childProfile);

    $filters = $tracking->filters($request);
    $query = $tracking->results($profile, $filters);
    $results = (clone $query)->latest('id')->simplePaginate(20)->withQueryString();
    $progress = $progressInsights->for($profile, $query);

    return view('progress', [
        'results' => $results,
        'summary' => $progress['summary'],
        'activitySummaries' => (
            $progress['activitySummaries']
        ),
        'insight' => $progress['insight'],
        'childProfile' => $profile,
        'tracking' => $tracking->for($profile, $filters),
    ]);
}

    /**
     * Guardar el resultado para un perfil del tutor.
     */
    public function store(Request $request): JsonResponse
    {
        abort_unless(
            $request->user()->isTutor(),
            403
        );

        $validated = $request->validate([
            'child_profile_id' => [
                'required',
                'integer',
            ],
            'activity_code' => [
                'required',
                'string',
                Rule::in(array_diff(array_keys(ActivityCatalog::ITEMS), ActivityCatalog::LEVEL_ONLY)),
            ],
            'activity_assignment_id' => ['nullable', 'integer', 'min:1'],
            'correct_answers' => [
                'required',
                'integer',
                'min:0',
                'max:6',
            ],
            'errors' => [
                'required',
                'integer',
                'min:0',
                'max:100',
            ],
            'duration_seconds' => [
                'required',
                'integer',
                'min:1',
                'max:3600',
            ],
            'level' => [
                'required',
                'integer',
                'min:1',
                'max:10',
            ],
        ]);

        $profile = $request->user()
            ->childProfiles()
            ->findOrFail($validated['child_profile_id']);

        $attributes = [
            'activity_code' => $validated['activity_code'],
            'correct_answers' => (int) $validated['correct_answers'],
            'errors' => (int) $validated['errors'],
            'attempts' => (int) $validated['correct_answers'] + (int) $validated['errors'],
            'duration_seconds' => (int) $validated['duration_seconds'],
            'level' => (int) $validated['level'],
            'completed' => true,
        ];
        if (isset($validated['activity_assignment_id'])) {
            abort_unless(ActivityAssignment::available(), 404);
            [$result, $created] = DB::transaction(function () use ($request, $profile, $validated, $attributes): array {
                $profile = ChildProfile::lockOwned($profile->id, $request->user()->id);
                $query = ActivityAssignment::query()->where('child_profile_id', $profile->id)
                    ->where('activity_code', $validated['activity_code'])->whereNull('withdrawn_at');
                $assignment = $query->findOrFail($validated['activity_assignment_id']);
                ActivityAssignment::ensureConsent($assignment->professional_profile_id, $profile->id, true);
                $assignment = $query->lockForUpdate()->findOrFail($assignment->id);
                abort_if($assignment->target_level !== null, 422, 'Esta tarea debe completarse en el motor de niveles.');
                if ($assignment->wasCompleted()) {
                    $existing = $assignment->result;
                    abort_unless($existing && $existing->only(array_keys($attributes)) === $attributes, 409, 'Ya hay un resultado para esta asignación.');
                    return [$existing, false];
                }
                $result = $profile->activityResults()->create($attributes);
                $assignment->update(['activity_result_id' => $result->id, 'completed_at' => now()]);
                \App\Services\LearningRewards::earn($assignment->child_profile_id, 'task:'.$assignment->id, 2);
                return [$result, true];
            });
        } else {
            $result = DB::transaction(fn () => ChildProfile::lockOwned($profile->id, $request->user()->id)
                ->activityResults()->create($attributes));
            $created = true;
        }

        return response()->json([
            'message' => 'Resultado guardado correctamente.',
            'result_id' => $result->id,
        ], $created ? 201 : 200);
    }
}
