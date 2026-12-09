<style>
    .et-section { --et-pine:#176B5B; --et-amber:#D99A45; --et-ink:#25342F; --et-muted:#53635b; --et-cream:#F7F6F0; --et-border:#D7DED4; }
    [data-color-mode=dark] .et-section { --et-ink:#e8f0ec; --et-muted:#c0cfc6; --et-border:#486057; --et-cream:#203830; color:var(--et-ink); color-scheme:dark; }
    .et-section { --et-correct: #176b5b; --et-error: #855900; }
    [data-color-mode=dark] .et-section { --et-correct: #9bd7c2; --et-error: #f3ca8c; }
    [data-color-mode=dark] .et-notice-row a { color: var(--et-correct); }
    [data-color-mode=dark] .et-section :is(.et-filters, .et-level-details summary, .et-level-item, .et-chart-wrap, .et-session-item, .et-period-item) { background:var(--et-cream); border-color:var(--et-border); }
    [data-color-mode=dark] .et-filters :is(input[type=number], input[type=date], select) { background:#172522; color:var(--et-ink); }
    [data-color-mode=dark] .et-level-details summary { color:#9bd7c2; }
    [data-color-mode=dark] .et-chart-svg polyline:first-of-type { stroke:#9bd7c2; }
    .et-filters {
        display: flex; flex-wrap: wrap; gap: .6rem; align-items: flex-end;
        padding: 14px 16px; border-radius: 13px;
        background: #FAFAF8; border: 1px solid var(--et-border);
        margin-bottom: 20px;
    }
    .et-filters .et-field { display: flex; flex-direction: column; gap: 4px; }
    .et-filters label { font-size: .78rem; font-weight: 700; color: var(--et-muted); text-transform: uppercase; letter-spacing: .04em; }
    .et-filters select, .et-filters input[type=number], .et-filters input[type=date] {
        padding: 7px 10px; border-radius: 9px; border: 1px solid #829287;
        font: inherit; font-size: .88rem; background: white; color: var(--et-ink);
        min-width: 120px;
    }
    .et-filter-actions { display: flex; gap: 8px; align-items: flex-end; }
    .et-filter-btn {
        padding: 8px 16px; border-radius: 9px; border: none;
        background: var(--et-pine); color: white; font: inherit;
        font-size: .88rem; font-weight: 700; cursor: pointer; transition: background .15s;
    }
    .et-filter-btn:hover { background: #105446; }
    .et-clear-link {
        padding: 8px 14px; border-radius: 9px; border: 1px solid var(--et-border);
        font-size: .88rem; font-weight: 600; color: var(--et-muted); text-decoration: none;
        transition: all .15s;
    }
    .et-clear-link:hover { border-color: var(--et-pine); color: var(--et-pine); }

    .et-motivation {
        display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 20px;
    }
    .et-stat-chip {
        padding: 8px 14px; border-radius: 999px;
        font-size: .88rem; font-weight: 700;
        background: #e6f4ef; color: #105446; border: 1px solid #c5e4d8;
    }
    .et-stat-chip--amber { background: #FFF3D9; color: #9a6700; border-color: #f0dea8; }

    .et-section-title {
        font-size: 1rem; font-weight: 800; color: var(--et-ink);
        margin: 20px 0 10px; padding-bottom: 8px; border-bottom: 1px solid var(--et-border);
    }

    .et-areas { display: grid; gap: 10px; }
    .et-area-row { display: grid; gap: 5px; }
    .et-area-label { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
    .et-area-name { font-size: .9rem; font-weight: 700; }
    .et-area-stats { font-size: .82rem; color: var(--et-muted); }
    .et-bar-track { height: 7px; border-radius: 999px; background: #E8EDE5; overflow: hidden; }
    .et-bar-fill { height: 100%; border-radius: 999px; background: linear-gradient(90deg, var(--et-pine), #2a9478); transition: width .5s; }

    .et-levels { display: grid; gap: 8px; }
    .et-level-details { border: 1px solid var(--et-border); border-radius: 11px; overflow: hidden; }
    .et-level-details summary {
        padding: 10px 14px; font-weight: 700; font-size: .9rem; cursor: pointer;
        background: #FAFAF8; color: var(--et-pine); list-style: none;
    }
    .et-level-details summary::-webkit-details-marker { display: none; }
    .et-level-details[open] summary { border-bottom: 1px solid var(--et-border); background: #e6f4ef; }
    .et-level-list { padding: 10px 14px; display: grid; gap: 6px; margin: 0; }
    .et-level-item {
        padding: 8px 12px; border-radius: 9px;
        background: white; border: 1px solid #E8EDE5;
        font-size: .88rem; color: var(--et-ink); line-height: 1.5;
        display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;
    }
    .et-level-badge {
        padding: 2px 9px; border-radius: 999px; font-size: .78rem; font-weight: 800;
        background: #e6f4ef; color: #105446; flex-shrink: 0;
    }

    .et-chart-wrap {
        padding: 16px; border-radius: 13px;
        background: white; border: 1px solid var(--et-border);
        margin-bottom: 12px;
    }
    .et-chart-label { font-size: .82rem; color: var(--et-muted); margin-bottom: 10px; }
    .et-chart-svg { display: block; width: 100%; max-width: 440px; height: auto; }
    .et-session-list { display: grid; gap: 6px; margin: 0; padding: 0; list-style: none; }
    .et-session-item {
        display: flex; align-items: center; gap: 10px; flex-wrap: wrap;
        padding: 8px 12px; border-radius: 9px;
        background: #FAFAF8; border: 1px solid #E8EDE5; font-size: .86rem;
    }
    .et-session-time { color: var(--et-muted); font-size: .8rem; flex-shrink: 0; }
    .et-meter-wrap { display: flex; align-items: center; gap: 5px; font-size: .82rem; }
    .et-meter-track { width: 60px; height: 6px; border-radius: 999px; background: #E8EDE5; overflow: hidden; }
    .et-meter-fill { height: 100%; border-radius: 999px; }
    .et-meter-fill--correct { background: var(--et-pine); }
    .et-meter-fill--error { background: var(--et-amber); }

    .et-period-list { display: grid; gap: 6px; margin: 0; padding: 0; list-style: none; }
    .et-period-item {
        padding: 10px 14px; border-radius: 9px;
        background: #FAFAF8; border: 1px solid #E8EDE5; font-size: .88rem; line-height: 1.5;
    }

    .et-notices { display: grid; gap: 6px; }
    .et-notice-row { font-size: .9rem; padding: 8px 0; border-bottom: 1px solid #E8EDE5; color: var(--et-ink); }
    .et-notice-row:last-child { border-bottom: none; }
    .et-notice-row a { color: var(--et-pine); font-weight: 700; text-decoration: none; }
    .et-notice-row a:hover { text-decoration: underline; }

    .et-q-list { display: grid; gap: 6px; margin: 0; padding: 0; list-style: none; }
    .et-q-item {
        display: flex; align-items: center; justify-content: space-between; gap: 10px;
        padding: 10px 14px; border-radius: 9px;
        background: white; border: 1px solid #E8EDE5; font-size: .88rem;
    }
    .et-q-badge {
        padding: 2px 9px; border-radius: 999px; font-size: .78rem; font-weight: 800;
        flex-shrink: 0;
    }
    .et-q-badge--done { background: #e6f4ef; color: #105446; }
    .et-q-badge--pending { background: #FFF3D9; color: #9a6700; }
    .et-q-name { font-weight: 600; color: var(--et-pine); text-decoration: none; }
    .et-q-name:hover { text-decoration: underline; }

    @media (prefers-reduced-motion: reduce) { .et-bar-fill, .et-meter-fill { transition: none; } }
</style>

<section class="history-card et-section" aria-labelledby="tracking-title">
    <h2 id="tracking-title">Seguimiento educativo</h2>

    <form method="GET" action="{{ url()->current() }}" class="et-filters">
        <div class="et-field">
            <label for="filter-activity">Actividad</label>
            <select id="filter-activity" name="activity">
                <option value="">Todas</option>
                @foreach ($tracking['catalog'] as $code => $activity)
                    <option value="{{ $code }}" @selected(($tracking['filters']['activity'] ?? '') === $code)>{{ $activity['name'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="et-field">
            <label for="filter-level">Nivel</label>
            <input id="filter-level" type="number" name="level" min="1" max="{{ \App\Services\EducationalLevels::MAX_LEVEL }}" value="{{ $tracking['filters']['level'] ?? '' }}" placeholder="—">
        </div>
        <div class="et-field">
            <label for="filter-from">Desde</label>
            <input id="filter-from" type="date" name="from" value="{{ $tracking['filters']['from'] ?? '' }}">
        </div>
        <div class="et-field">
            <label for="filter-to">Hasta</label>
            <input id="filter-to" type="date" name="to" value="{{ $tracking['filters']['to'] ?? '' }}">
        </div>
        <div class="et-filter-actions">
            <button class="et-filter-btn" type="submit">Filtrar</button>
            <a class="et-clear-link" href="{{ url()->current() }}">Limpiar</a>
        </div>
    </form>

    @if ($tracking['motivation'])
        <div class="et-motivation">
            <span class="et-stat-chip">{{ $tracking['motivation']['earned'] }} puntos ganados</span>
            <span class="et-stat-chip--et-amber et-stat-chip" style="background:#FFF3D9;color:#855900;border-color:#f0dea8">Racha {{ $tracking['motivation']['streak'] }} días</span>
        </div>
    @endif

    @if ($tracking['areas']->isNotEmpty())
        @php $maxSessions = max(1, $tracking['areas']->max('sessions')); @endphp
        <h3 class="et-section-title">Resumen por área</h3>
        <div class="et-areas">
            @foreach ($tracking['areas'] as $row)
                <div class="et-area-row" aria-label="{{ $tracking['catalog'][$row->activity_code]['area'] ?? $row->activity_code }} · {{ $row->sessions }} sesiones">
                    <div class="et-area-label">
                        <span class="et-area-name">{{ $tracking['catalog'][$row->activity_code]['area'] ?? $row->activity_code }}</span>
                        <span class="et-area-stats">{{ $row->sessions }} ses. · {{ $row->errors }} err. · {{ round($row->seconds) }} s</span>
                    </div>
                    <div class="et-bar-track" role="meter" aria-valuenow="{{ $row->sessions }}" aria-valuemin="0" aria-valuemax="{{ $maxSessions }}">
                        <div class="et-bar-fill" style="width:{{ round($row->sessions / $maxSessions * 100) }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @if ($tracking['timeline']->isNotEmpty())
            <details>
                <summary>Sesiones por fecha, actividad y nivel</summary>
                <ul>
                    @foreach ($tracking['timeline'] as $day)
                        <li>{{ $day->day }} · {{ $tracking['catalog'][$day->activity_code]['area'] ?? $day->activity_code }} · Nivel {{ $day->level }}
                            · {{ $day->sessions }} sesiones · {{ $day->correct }} aciertos · {{ $day->errors }} errores · {{ round($day->seconds) }} s de media</li>
                    @endforeach
                </ul>
            </details>
    @endif

    @if ($tracking['byLevel']->isNotEmpty())
        <h3 class="et-section-title">Práctica y errores por nivel</h3>
        <div class="et-levels">
            @foreach ($tracking['byLevel'] as $code => $levels)
                <details class="et-level-details">
                    <summary>{{ $tracking['catalog'][$code]['area'] ?? $code }}</summary>
                    <ul class="et-level-list">
                        @foreach ($levels as $level)
                            <li class="et-level-item">
                                <span>Nivel {{ $level->level }} · {{ $level->completions }} de {{ $level->sessions }} completas · {{ $level->errors }}/{{ $level->attempts }} err.</span>
                                <span class="et-level-badge">{{ round($level->seconds) }} s</span>
                            </li>
                        @endforeach
                    </ul>
                </details>
            @endforeach
        </div>
    @endif

    <h3 class="et-section-title">Evolución de sesiones comparables</h3>
    @if ($tracking['comparable']->isNotEmpty())
        @php $last = $tracking['latest']; $max = max(1, $tracking['comparable']->max('correct_answers'), $tracking['comparable']->max('errors')); @endphp
        <div class="et-chart-wrap">
            <p class="et-chart-label">{{ $tracking['catalog'][$last->activity_code]['area'] ?? $last->activity_code }} · Nivel {{ $last->level }}{{ $last->game_version ? ' · v'.$last->game_version : '' }}</p>
            @if ($tracking['comparable']->count() > 1)
                @php
                    $n = $tracking['comparable']->count();
                    $correctPoints = $tracking['comparable']->map(fn ($row, $i) => (20 + round(380 * $i / ($n - 1))).','.(90 - round(75 * $row->correct_answers / $max)))->implode(' ');
                    $errorPoints   = $tracking['comparable']->map(fn ($row, $i) => (20 + round(380 * $i / ($n - 1))).','.(90 - round(75 * $row->errors / $max)))->implode(' ');
                @endphp
                <svg class="et-chart-svg" viewBox="0 0 420 110" aria-hidden="true" focusable="false">
                    <line x1="20" y1="10" x2="20" y2="90" stroke="#D7DED4" stroke-width="1"/>
                    <line x1="20" y1="90" x2="400" y2="90" stroke="#D7DED4" stroke-width="1"/>
                    <polyline points="{{ $correctPoints }}" fill="none" stroke="#176B5B" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/>
                    <polyline points="{{ $errorPoints }}" fill="none" stroke="#D99A45" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" stroke-dasharray="5 3"/>
                </svg>
                <div style="display:flex;gap:12px;font-size:.78rem;color:var(--et-muted);margin-top:4px">
                    <span style="display:flex;align-items:center;gap:5px"><span style="width:14px;height:3px;background:#176B5B;border-radius:2px;display:inline-block"></span>Aciertos</span>
                    <span style="display:flex;align-items:center;gap:5px"><span style="width:14px;height:3px;background:#D99A45;border-radius:2px;display:inline-block"></span>Errores</span>
                </div>
            @endif
        </div>
        <ul class="et-session-list">
            @foreach ($tracking['comparable'] as $session)
                <li class="et-session-item">
                    <span class="et-session-time">{{ $session->created_at->timezone('America/La_Paz')->format('d/m/Y H:i') }}</span>
                    <div class="et-meter-wrap">
                        <div class="et-meter-track" aria-hidden="true"><div class="et-meter-fill et-meter-fill--correct" style="width:{{ $max > 0 ? round($session->correct_answers / $max * 100) : 0 }}%"></div></div>
                        <span style="color:var(--et-correct);font-weight:700">{{ $session->correct_answers }} ac.</span>
                    </div>
                    <div class="et-meter-wrap">
                        <div class="et-meter-track" aria-hidden="true"><div class="et-meter-fill et-meter-fill--error" style="width:{{ $max > 0 ? round($session->errors / $max * 100) : 0 }}%"></div></div>
                        <span style="color:var(--et-error);font-weight:700">{{ $session->errors }} err.</span>
                    </div>
                </li>
            @endforeach
        </ul>
    @else
        <p style="color:var(--et-muted);font-size:.93rem">Aún no hay sesiones que coincidan con los filtros.</p>
    @endif

    @if ($tracking['periods'])
        @php $anchor = $tracking['periods']['anchor']; @endphp
        <h3 class="et-section-title">Comparación entre periodos</h3>
        <p style="color:var(--et-muted);font-size:.88rem;margin-bottom:10px">{{ $tracking['catalog'][$anchor->activity_code]['area'] ?? $anchor->activity_code }} · Nivel {{ $anchor->level }} · Sesiones de la misma etapa y versión. La duración incluye pausas.</p>
        <ul class="et-period-list">
            @foreach ($tracking['periods']['windows'] as $period)
                @php $data = $period['result']; @endphp
                <li class="et-period-item">
                    <strong>{{ $period['label'] }}</strong> <span style="color:var(--et-muted);font-size:.82rem">({{ $period['dates'] }})</span> —
                    @if ($data->sessions)
                        {{ $data->sessions }} sesiones · {{ round($data->correct / $data->sessions, 1) }} ac. y {{ round($data->errors / $data->sessions, 1) }} err./ses. · {{ round($data->seconds) }} s medio
                    @else
                        <span style="color:var(--et-muted)">Sin sesiones comparables</span>
                    @endif
                </li>
            @endforeach
        </ul>
    @elseif ($tracking['professional'])
        <p style="color:var(--et-muted);font-size:.88rem;margin-top:12px">Para comparar periodos, elige un intervalo de hasta 366 días que incluya partidas del motor de niveles.</p>
    @endif

    @if ($tracking['levels']->isNotEmpty())
        <h3 class="et-section-title">Niveles completados</h3>
        <div class="et-motivation">
            @foreach ($tracking['levels'] as $code => $count)
                <span class="et-stat-chip">{{ $tracking['catalog'][$code]['area'] ?? $code }} · {{ $count }} niveles</span>
            @endforeach
        </div>
    @endif

    <h3 class="et-section-title">Avisos del perfil</h3>
    <div class="et-notices">
        @if ($messageThread ?? null)
            <div class="et-notice-row">
                <a href="{{ route('educational-messages.show', $messageThread) }}">Conversar con el tutor sobre este perfil</a>
            </div>
        @endif
        @if ($tracking['pending'] !== null)
            <div class="et-notice-row">{{ $tracking['pending'] }} actividades asignadas pendientes.</div>
        @endif
        @if ($tracking['routine'] !== null)
            <div class="et-notice-row">Rutina semanal: <strong>{{ $tracking['routine'] }}</strong> de {{ $childProfile->routine_weekly_target }} sesiones.</div>
        @endif
        @if ($tracking['questionnaireCounts'])
            <div class="et-notice-row">{{ $tracking['questionnaireCounts']['assigned'] }} cuestionarios asignados · {{ $tracking['questionnaireCounts']['answered'] }} respondidos.</div>
        @endif
    </div>

    @if ($tracking['questionnaires']->isNotEmpty())
        <ul class="et-q-list" style="margin-top:10px">
            @foreach ($tracking['questionnaires'] as $assignment)
                <li class="et-q-item">
                    @if (!$tracking['professional'] || $assignment->isCompleted())
                        <a class="et-q-name" href="{{ route($tracking['professional'] ? 'professional.questionnaires.results.show' : 'assigned-questionnaires.show', $assignment) }}">{{ $assignment->version->snapshot['title'] }}</a>
                    @else
                        <span>{{ $assignment->version->snapshot['title'] }}</span>
                    @endif
                    <span class="et-q-badge {{ $assignment->isCompleted() ? 'et-q-badge--done' : 'et-q-badge--pending' }}">{{ $assignment->isCompleted() ? 'Entregado' : 'Pendiente' }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</section>
