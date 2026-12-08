<?php

namespace App\Services;

use App\Models\ActivityAssignment;
use App\Models\ChildProfile;
use App\Models\EducationalGameAttempt;
use App\Models\ProfessionalConsent;
use App\Models\QuestionnaireAssignment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class EducationalTracking
{
    public function filters(Request $request): array
    {
        return $request->validate([
            'activity' => ['nullable', 'string', Rule::in(array_keys(ActivityCatalog::ITEMS))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')],
        ]);
    }

    public function results(ChildProfile $profile, array $filters): Builder
    {
        return $profile->activityResults()->getQuery()
            ->when($filters['activity'] ?? null, fn ($query, $activity) => $query->where('activity_code', $activity))
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->where('created_at', '>=', Carbon::parse($date, 'America/La_Paz')->startOfDay()->utc()))
            ->when($filters['to'] ?? null, fn ($query, $date) => $query->where('created_at', '<', Carbon::parse($date, 'America/La_Paz')->addDay()->startOfDay()->utc()));
    }

    public function for(ChildProfile $profile, array $filters, ?int $professional = null): array
    {
        $query = $this->results($profile, $filters);
        $latest = (clone $query)->latest('id')->first();
        $versioned = EducationalGameAttempt::available();
        $stage = $latest?->game_version ? $latest->gameAttempt?->stage : null;
        $revisions = \App\Models\EducationalLevelRevision::available();
        $revisionId = $latest?->game_version ? $latest->gameAttempt?->educational_level_revision_id : null;
        $comparable = $latest ? (clone $query)->where('activity_code', $latest->activity_code)->where('level', $latest->level)
            ->when($versioned, fn ($q) => $q->where('game_version', $latest->game_version))
            ->when($latest->game_version, fn ($q) => $q->whereHas('gameAttempt', fn ($run) => $run->where('stage', $stage)
                ->when($revisions, fn ($matching) => $matching->where('educational_level_revision_id', $revisionId))))
            ->latest('created_at')->latest('id')->limit(12)->get()->reverse()->values() : collect();
        $levels = $versioned ? (clone $query)->whereNotNull('game_version')->where('completed', true)
            ->select('activity_code', 'level')->distinct()->get()->groupBy('activity_code')->map->count() : collect();
        $pending = ActivityAssignment::available() ? ActivityAssignment::consented()->where('child_profile_id', $profile->id)
            ->when($professional, fn ($q, $id) => $q->where('professional_profile_id', $id))
            ->whereNull('completed_at')->whereNull('withdrawn_at')->count() : null;
        $questionnaires = QuestionnaireAssignment::responsesAvailable() ? $profile->questionnaireAssignments()->whereHas('version')
            ->whereHas('questionnaire', function ($query) use ($profile, $professional): void {
                $query->when($professional, fn ($q, $id) => $q->where('professional_profile_id', $id));
                $query->whereHas('professionalProfile.childProfiles', function ($q) use ($profile): void {
                    $q->where('child_profiles.id', $profile->id);
                    ProfessionalConsent::restrict($q, 'allow_questionnaires');
                });
            })->with('version')->latest('assigned_at')->limit(8)->get() : collect();

        return [
            'filters' => $filters, 'catalog' => ActivityCatalog::ITEMS, 'latest' => $latest,
            'comparable' => $comparable, 'levels' => $levels, 'pending' => $pending, 'questionnaires' => $questionnaires,
            'routine' => $profile->routine_weekly_target ? StudentExperience::completedRoutine($profile) : null,
            'professional' => $professional !== null,
        ];
    }
}
