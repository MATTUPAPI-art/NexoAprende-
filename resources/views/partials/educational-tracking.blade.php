<section class="history-card" aria-labelledby="tracking-title">
    <h2 id="tracking-title">Seguimiento educativo</h2>
    <form method="GET" action="{{ url()->current() }}">
        <label for="filter-activity">Actividad</label>
        <select id="filter-activity" name="activity">
            <option value="">Todas</option>
            @foreach ($tracking['catalog'] as $code => $activity)
                <option value="{{ $code }}" @selected(($tracking['filters']['activity'] ?? '') === $code)>{{ $activity['name'] }}</option>
            @endforeach
        </select>
        <label for="filter-from">Desde</label>
        <input id="filter-from" type="date" name="from" value="{{ $tracking['filters']['from'] ?? '' }}">
        <label for="filter-to">Hasta</label>
        <input id="filter-to" type="date" name="to" value="{{ $tracking['filters']['to'] ?? '' }}">
        <button type="submit">Filtrar historial</button>
        <a href="{{ url()->current() }}">Limpiar filtros</a>
    </form>
    <h3>Evolución de sesiones comparables</h3>
    @if ($tracking['comparable']->isNotEmpty())
        @php($last = $tracking['latest'])
        @php($max = max(1, $tracking['comparable']->max('correct_answers'), $tracking['comparable']->max('errors')))
        <p>{{ $tracking['catalog'][$last->activity_code]['area'] ?? $last->activity_code }} · Nivel {{ $last->level }} · {{ $last->game_version ? 'Versión '.$last->game_version : 'Demo' }}</p>
        @if ($tracking['comparable']->count() > 1)
            @php($points = $tracking['comparable']->map(fn ($row, $i) => (10 + round(300 * $i / ($tracking['comparable']->count() - 1))).','.(90 - round(80 * $row->correct_answers / $max)))->implode(' '))
            <p>Aciertos por sesión, del registro más antiguo al más reciente.</p>
            <svg viewBox="0 0 320 100" width="320" style="max-width:100%;height:auto" aria-hidden="true" focusable="false">
                <path d="M10 10 V90 H310" fill="none" stroke="currentColor" stroke-opacity=".45" />
                <polyline points="{{ $points }}" fill="none" stroke="currentColor" stroke-width="3" />
            </svg>
        @endif
        <ul>
            @foreach ($tracking['comparable'] as $session)
                <li>{{ $session->created_at->timezone('America/La_Paz')->format('d/m/Y H:i') }}
                    <meter min="0" max="{{ $max }}" value="{{ $session->correct_answers }}" aria-label="Aciertos"></meter> {{ $session->correct_answers }} aciertos
                    <meter min="0" max="{{ $max }}" value="{{ $session->errors }}" aria-label="Errores"></meter> {{ $session->errors }} errores
                </li>
            @endforeach
        </ul>
    @else
        <p>Aún no hay sesiones que coincidan con los filtros.</p>
    @endif
    @if ($tracking['levels']->isNotEmpty())
        <h3>Niveles completados</h3>
        <ul>
            @foreach ($tracking['levels'] as $code => $count)
                <li>{{ $tracking['catalog'][$code]['area'] ?? $code }} · {{ $count }} niveles distintos</li>
            @endforeach
        </ul>
    @endif
    <h3>Avisos del perfil</h3>
    @if ($tracking['pending'] !== null)
        <p>{{ $tracking['pending'] }} actividades asignadas pendientes.</p>
    @endif
    @if ($tracking['routine'] !== null)
        <p>Rutina semanal: {{ $tracking['routine'] }} de {{ $childProfile->routine_weekly_target }} sesiones.</p>
    @endif
    @if ($tracking['questionnaires']->isNotEmpty())
        <ul>
            @foreach ($tracking['questionnaires'] as $assignment)
                <li>
                    @if (!$tracking['professional'] || $assignment->isCompleted())
                        <a href="{{ route($tracking['professional'] ? 'professional.questionnaires.results.show' : 'assigned-questionnaires.show', $assignment) }}">{{ $assignment->version->snapshot['title'] }}</a>
                    @else
                        {{ $assignment->version->snapshot['title'] }}
                    @endif
                    · {{ $assignment->isCompleted() ? 'Entregado' : 'Pendiente' }}
                </li>
            @endforeach
        </ul>
    @endif
</section>
