<?php

namespace App\Services;

use App\Models\ChildProfile;
use App\Models\EducationalGameAttempt;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Builder;

class ProgressInsights
{
    /**
     * Construir las estadísticas descriptivas de un perfil.
     *
     * @return array<string, mixed>
     */
    public function for(ChildProfile $profile, ?Builder $results = null): array
    {
        $query = $results ?? $profile->activityResults()->getQuery();
        $attemptColumns = 'gameAttempt:id,activity_result_id,stage'.(\App\Models\EducationalLevelRevision::available() ? ',educational_level_revision_id' : '');
        $allResults = (clone $query)->when(EducationalGameAttempt::available(), fn ($q) => $q->with($attemptColumns))
            ->latest('id')->limit(250)->get();

        return [
            'summary' => $this->summary($allResults),
            'activitySummaries' => $this->activitySummaries(
                $allResults
            ),
            'insight' => $this->insight($allResults),
        ];
    }

    /**
     * Resumen general.
     *
     * @return array<string, int|float|null>
     */
    private function summary(Collection $results): array
    {
        return [
            'sessions' => $results->count(),
            'best_time' => $results->min('duration_seconds'),
            'total_correct' => $results->sum('correct_answers'),
            'total_errors' => $results->sum('errors'),
            'average_correct' => $this->average(
                $results,
                'correct_answers'
            ),
            'average_errors' => $this->average(
                $results,
                'errors'
            ),
            'average_time' => $this->average(
                $results,
                'duration_seconds'
            ),
            'highest_level' => $results->max('level') ?? 0,
        ];
    }

    /**
     * Resumen separado por actividad.
     *
     * @return array<int, array<string, int|float|string>>
     */
    private function activitySummaries(
        Collection $results
    ): array {
        $activities = ActivityCatalog::ITEMS;

        $summaries = [];

        foreach ($activities as $code => $activity) {
            $activityResults = $results
                ->where('activity_code', $code)
                ->values();

            if ($activityResults->isEmpty()) {
                continue;
            }

            $summaries[] = [
                'code' => $code,
                'name' => $activity['name'],
                'area' => $activity['area'],
                'sessions' => $activityResults->count(),
                'average_correct' => $this->average(
                    $activityResults,
                    'correct_answers'
                ),
                'average_errors' => $this->average(
                    $activityResults,
                    'errors'
                ),
                'average_time' => $this->average(
                    $activityResults,
                    'duration_seconds'
                ),
                'highest_level' => (
                    $activityResults->max('level') ?? 0
                ),
            ];
        }

        return $summaries;
    }

    /**
     * Comparar las dos sesiones más recientes
     * de una misma actividad.
     *
     * @return array<string, string|null>
     */
    private function insight(Collection $results): array
    {
        $latest = $results->first();

        if ($latest === null) {
            return [
                'type' => 'neutral',
                'title' => 'Todavía no hay resultados',
                'message' => (
                    'Completa una actividad para comenzar '
                    .'a observar el progreso.'
                ),
                'activity_code' => null,
            ];
        }

        $activityResults = $results
            ->where(
                'activity_code',
                $latest->activity_code
            )->where('level', $latest->level)->where('game_version', $latest->game_version)
            ->filter(fn ($row) => !$latest->game_version || ($latest->gameAttempt && $row->gameAttempt?->stage === $latest->gameAttempt->stage
                && $row->gameAttempt?->educational_level_revision_id === $latest->gameAttempt->educational_level_revision_id))
            ->values();

        if ($activityResults->count() < 2) {
            return [
                'type' => 'neutral',
                'title' => 'Primer resultado registrado',
                'message' => (
                    'Se necesita otra sesión de esta actividad '
                    .'para realizar una comparación.'
                ),
                'activity_code' => $latest->activity_code,
            ];
        }

        $previous = $activityResults->get(1);
        $changes = [];
        $someDeclined = $latest->correct_answers < $previous->correct_answers || $latest->errors > $previous->errors;

        if (
            $latest->correct_answers
            > $previous->correct_answers
        ) {
            $difference = (
                $latest->correct_answers
                - $previous->correct_answers
            );

            $changes[] = "aumentó {$difference} acierto(s)";
        }

        if ($latest->errors < $previous->errors) {
            $difference = (
                $previous->errors
                - $latest->errors
            );

            $changes[] = "redujo {$difference} error(es)";
        }
        if ($latest->correct_answers < $previous->correct_answers) {
            $changes[] = 'registró '.($previous->correct_answers - $latest->correct_answers).' aciertos menos';
        }
        if ($latest->errors > $previous->errors) {
            $changes[] = 'registró '.($latest->errors - $previous->errors).' errores más';
        }

        if (
            $latest->game_version === null && $latest->duration_seconds
            < $previous->duration_seconds
        ) {
            $difference = (
                $previous->duration_seconds
                - $latest->duration_seconds
            );

            $changes[] = "redujo su tiempo en {$difference} s";
        }

        if ($changes === []) {
            return [
                'type' => 'neutral',
                'title' => 'Desempeño estable',
                'message' => (
                    'La sesión más reciente mantiene resultados '
                    .'similares a la anterior.'
                ),
                'activity_code' => $latest->activity_code,
            ];
        }

        return [
            'type' => $someDeclined ? 'neutral' : 'positive',
            'title' => $someDeclined ? 'Cambios entre sesiones' : 'Avance observado',
            'message' => (
                'Respecto a la sesión anterior, '
                .implode(', ', $changes)
                .'.'
            ),
            'activity_code' => $latest->activity_code,
        ];
    }

    /**
     * Calcular un promedio con un decimal.
     */
    private function average(
        Collection $results,
        string $field
    ): float {
        if ($results->isEmpty()) {
            return 0;
        }

        return round(
            (float) $results->avg($field),
            1
        );
    }
}
