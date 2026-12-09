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
            'level' => ['nullable', 'integer', 'between:1,'.EducationalLevels::MAX_LEVEL],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')],
        ]);
    }

    public function results(ChildProfile $profile, array $filters): Builder
    {
        return $profile->activityResults()->getQuery()
            ->when($filters['activity'] ?? null, fn ($query, $activity) => $query->where('activity_code', $activity))
            ->when($filters['level'] ?? null, fn ($query, $level) => $query->where('level', $level))
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->where('created_at', '>=', Carbon::parse($date, 'America/La_Paz')->startOfDay()->utc()))
            ->when($filters['to'] ?? null, fn ($query, $date) => $query->where('created_at', '<', Carbon::parse($date, 'America/La_Paz')->addDay()->startOfDay()->utc()));
    }

    public function for(ChildProfile $profile, array $filters, ?int $professional = null): array
    {
        $query = $this->results($profile, $filters);
        $latest = (clone $query)->latest('created_at')->latest('id')->first();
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
        $questionnaireQuery = QuestionnaireAssignment::responsesAvailable() ? $profile->questionnaireAssignments()->whereHas('version')
            ->whereHas('questionnaire', function ($query) use ($profile, $professional): void {
                $query->when($professional, fn ($q, $id) => $q->where('professional_profile_id', $id));
                $query->whereHas('professionalProfile.childProfiles', function ($q) use ($profile): void {
                    $q->where('child_profiles.id', $profile->id);
                    ProfessionalConsent::restrict($q, 'allow_questionnaires');
                });
            }) : null;
        $questionnaires = $questionnaireQuery ? (clone $questionnaireQuery)->with('version')->latest('assigned_at')->limit(8)->get() : collect();
        $areas = (clone $query)->selectRaw('activity_code, count(*) as sessions, sum(errors) as errors, avg(duration_seconds) as seconds')
            ->groupBy('activity_code')->orderBy('activity_code')->get();
        $byLevel = $versioned ? (clone $query)->whereNotNull('game_version')
            ->selectRaw('activity_code, level, count(*) as sessions, sum(errors) as errors, sum(attempts) as attempts,
                avg(duration_seconds) as seconds, sum(case when completed then 1 else 0 end) as completions')
            ->groupBy('activity_code', 'level')->orderBy('activity_code')->orderBy('level')->get()->groupBy('activity_code') : collect();
        $periods = $professional && $versioned ? $this->comparePeriods($profile, $filters, $revisions) : null;
        $rewards = LearningRewards::summary($profile->id);
        $date = $query->getModel()->getConnection()->getDriverName() === 'pgsql'
            ? "(created_at AT TIME ZONE 'UTC' AT TIME ZONE 'America/La_Paz')::date"
            : "date(created_at, '-4 hours')";
        $timeline = (clone $query)->selectRaw("$date as day, activity_code, level, count(*) as sessions,
            sum(correct_answers) as correct, sum(errors) as errors, avg(duration_seconds) as seconds")
            ->groupByRaw("$date, activity_code, level")->orderByDesc('day')->orderBy('activity_code')->orderBy('level')->limit(180)->get();

        return [
            'filters' => $filters, 'catalog' => ActivityCatalog::ITEMS, 'latest' => $latest,
            'comparable' => $comparable, 'levels' => $levels, 'pending' => $pending, 'questionnaires' => $questionnaires,
            'routine' => $profile->routine_weekly_target ? StudentExperience::completedRoutine($profile) : null,
            'professional' => $professional !== null, 'areas' => $areas, 'periods' => $periods, 'byLevel' => $byLevel, 'timeline' => $timeline,
            'motivation' => $rewards ? ['earned' => $rewards['earned'], 'streak' => $rewards['streak']] : null,
            'questionnaireCounts' => $questionnaireQuery ? [
                'assigned' => (clone $questionnaireQuery)->count(),
                'answered' => $questionnaireQuery->whereNotNull('completed_at')->count(),
            ] : null,
        ];
    }

    private function comparePeriods(ChildProfile $profile, array $filters, bool $revisions): ?array
    {
        $to = Carbon::parse($filters['to'] ?? now('America/La_Paz')->toDateString(), 'America/La_Paz');
        $from = isset($filters['from']) ? Carbon::parse($filters['from'], 'America/La_Paz') : $to->copy()->subDays(13);
        if ($from->gt($to) || $from->diffInDays($to) >= 366) {
            return null;
        }
        $anchor = $this->results($profile, array_replace($filters, ['from' => $from->toDateString(), 'to' => $to->toDateString()]))
            ->whereNotNull('game_version')->whereHas('gameAttempt')->with('gameAttempt')->latest('created_at')->latest('id')->first();
        if (!$anchor) {
            return null;
        }

        $duration = (int) $from->diffInDays($to) + 1;
        $windows = [
            ['Periodo anterior', $from->copy()->subDays($duration), $from->copy()->subDay()],
            ['Periodo seleccionado', $from, $to],
        ];

        $stats = array_map(function (array $window) use ($profile, $anchor, $revisions): array {
            [$label, $start, $end] = $window;
            $result = $this->results($profile, ['from' => $start->toDateString(), 'to' => $end->toDateString(),
                'activity' => $anchor->activity_code, 'level' => $anchor->level])
                ->where('game_version', $anchor->game_version)
                ->whereHas('gameAttempt', fn ($run) => $run->where('stage', $anchor->gameAttempt->stage)
                    ->when($revisions, fn ($q) => $q->where('educational_level_revision_id', $anchor->gameAttempt->educational_level_revision_id)))
                ->selectRaw('count(*) as sessions, sum(correct_answers) as correct, sum(errors) as errors, avg(duration_seconds) as seconds')->first();

            return ['label' => $label, 'dates' => $start->format('d/m/Y').' – '.$end->format('d/m/Y'), 'result' => $result];
        }, $windows);

        return ['anchor' => $anchor, 'windows' => $stats];
    }
}
