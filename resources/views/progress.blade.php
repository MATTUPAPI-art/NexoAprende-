<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('partials.color-mode')

    <title>
        Progreso de {{ $childProfile->name }} | Lúmina
    </title>

    <style>
        :root {
            --primary: #176B5B;
            --primary-dark: #105446;
            --primary-soft: #e6f4ef;
            --background: #F7F6F0;
            --surface: #ffffff;
            --text: #25342F;
            --muted: #53635b;
            --border: #D7DED4;
            --success: #146c43;
            --success-soft: #effbf4;
            --warning: #6b541f;
            --warning-soft: #fff9e9;
            --shadow: 0 8px 24px rgba(23,37,34,.06);
        }
        [data-color-mode=dark] {
            color-scheme: dark;
            --background: #111c19; --surface: #1a2b25; --text: #e8f0ec;
            --muted: #9ab5aa; --border: #263d34; --primary: #2a9d84;
            --primary-dark: #1e7a66; --primary-soft: #132d26;
            --success-soft: #1a3028; --warning-soft: #2a2010; --warning: #f3ca8c;
        }
        [data-color-mode=dark] body { background: var(--background); color: var(--text); }
        [data-color-mode=dark] .summary-card,
        [data-color-mode=dark] .insight-card,
        [data-color-mode=dark] .activity-summary-card,
        [data-color-mode=dark] .history-card,
        [data-color-mode=dark] .bar-chart-card { background: var(--surface); border-color: var(--border); }
        [data-color-mode=dark] .insight-card--positive { background: #1a3028; border-color: #2e5c48; }
        [data-color-mode=dark] .bar-chart-bar { box-shadow: inset 0 -3px 0 rgba(0,0,0,.3); }
        [data-color-mode=dark] :is(.profile-stage, .summary-card strong, .insight-label, .activity-area) { color: #9bd7c2; }
        [data-color-mode=dark] .activity-metrics div { background: #203830; }
        [data-color-mode=dark] .history-card td { color: var(--text); }
        [data-color-mode=dark] .back-button { background: #176b5b; }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: var(--background);
            color: var(--text);
            font-family: Inter, system-ui, -apple-system, sans-serif;
        }

        .container {
            width: min(1100px, calc(100% - 32px));
            margin: 0 auto;
            padding: 32px 0 48px;
        }

        .top-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 32px;
        }

        .brand {
            margin: 0;
            color: var(--primary);
            font-size: 1.4rem;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 18px;
            border-radius: 12px;
            background: var(--primary);
            color: #ffffff;
            font-weight: 700;
            text-decoration: none;
        }

        .back-button:hover {
            background: var(--primary-dark);
        }

        .header {
            margin-bottom: 28px;
        }

        .header h2 {
            margin: 0 0 8px;
            font-size: clamp(1.8rem, 4vw, 2.6rem);
        }

        .header p {
            max-width: 720px;
            margin: 0;
            color: var(--muted);
            line-height: 1.6;
        }

        .profile-stage {
            display: inline-flex;
            margin-top: 14px;
            padding: 7px 11px;
            border-radius: 999px;
            color: var(--primary-dark);
            background: var(--primary-soft);
            font-size: 0.8rem;
            font-weight: 800;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(
                auto-fit,
                minmax(170px, 1fr)
            );
            gap: 16px;
            margin-bottom: 28px;
        }

        .summary-card {
            padding: 22px;
            border: 1px solid var(--border);
            border-radius: 18px;
            background: var(--surface);
            box-shadow: var(--shadow);
        }

        .summary-card span {
            display: block;
            margin-bottom: 8px;
            color: var(--muted);
            font-size: 0.9rem;
        }

        .summary-card strong {
            color: var(--primary-dark);
            font-size: 1.8rem;
        }

        .insight-card {
            margin-bottom: 28px;
            padding: 22px;
            border: 1px solid #cfd5e4;
            border-radius: 18px;
            background: var(--surface);
            box-shadow: var(--shadow);
        }

        .insight-card--positive {
            border-color: #98d6b2;
            background: var(--success-soft);
        }

        .insight-card--neutral {
            border-color: #d9ddea;
            background: #f8f9fc;
        }

        .insight-label {
            display: inline-flex;
            margin-bottom: 12px;
            padding: 6px 10px;
            border-radius: 999px;
            color: var(--primary-dark);
            background: var(--primary-soft);
            font-size: 0.76rem;
            font-weight: 900;
            letter-spacing: 0.03em;
            text-transform: uppercase;
        }

        .insight-card--positive .insight-label {
            color: #126b42;
            background: #d9f4e4;
        }

        .insight-card h3 {
            margin: 0 0 8px;
        }

        .insight-card p {
            margin: 0;
            color: var(--muted);
            line-height: 1.6;
        }

        /* ─── BAR CHART ─── */
        .bar-chart-card {
            margin-bottom: 28px;
            padding: 26px 28px 20px;
            border: 1px solid var(--border);
            border-radius: 20px;
            background: var(--surface);
            box-shadow: var(--shadow);
        }
        .bar-chart-header {
            display: flex; align-items: baseline; justify-content: space-between;
            gap: 16px; margin-bottom: 20px; flex-wrap: wrap;
        }
        .bar-chart-header h3 { margin: 0; font-size: 1.1rem; font-weight: 800; color: var(--text); }
        .bar-chart-header p { margin: 0; font-size: .84rem; color: var(--muted); }
        .bar-chart {
            display: flex; align-items: flex-end; gap: 10px; height: 160px;
            padding: 0 0 8px; border-bottom: 2px solid var(--border);
            margin-bottom: 12px;
        }
        .bar-chart-col {
            flex: 1; min-width: 48px; display: flex;
            flex-direction: column; align-items: center; gap: 5px;
        }
        .bar-chart-bar {
            width: 100%; border-radius: 7px 7px 0 0;
            background: linear-gradient(180deg, var(--primary) 0%, var(--primary-dark) 100%);
            min-height: 4px; transition: height .6s cubic-bezier(.25,.46,.45,.94);
            box-shadow: inset 0 -3px 0 rgba(0,0,0,.12), 0 2px 8px rgba(23,107,91,.2);
            position: relative;
        }
        .bar-chart-bar::after {
            content: attr(data-value);
            position: absolute; top: -22px; left: 50%; transform: translateX(-50%);
            font-size: .72rem; font-weight: 800; color: var(--primary-dark);
            white-space: nowrap;
        }
        [data-color-mode=dark] .bar-chart-bar::after { color: #7ecbab; }
        .bar-chart-col--errors .bar-chart-bar {
            background: linear-gradient(180deg, #d97b2a 0%, #b05c18 100%);
            box-shadow: inset 0 -3px 0 rgba(0,0,0,.12), 0 2px 8px rgba(217,123,42,.2);
        }
        [data-color-mode=dark] .bar-chart-col--errors .bar-chart-bar::after { color: #d4a860; }
        .bar-chart-label {
            font-size: .72rem; font-weight: 700; color: var(--muted);
            text-align: center; line-height: 1.3;
        }
        .bar-chart-legend {
            display: flex; gap: 16px; flex-wrap: wrap;
        }
        .bar-chart-legend-item {
            display: flex; align-items: center; gap: 6px;
            font-size: .78rem; color: var(--muted); font-weight: 600;
        }
        .bar-chart-legend-dot {
            width: 10px; height: 10px; border-radius: 3px;
        }
        .bar-chart-explain {
            margin-top: 12px; padding: 12px 14px; border-radius: 11px;
            background: var(--primary-soft); color: var(--primary-dark);
            font-size: .84rem; line-height: 1.55;
            border-left: 3px solid var(--primary);
        }
        [data-color-mode=dark] .bar-chart-explain { color: #7ecbab; }

        .activity-summary-section {
            margin-bottom: 28px;
        }

        .activity-summary-section h3 {
            margin: 0 0 8px;
        }

        .activity-summary-description {
            margin: 0 0 16px;
            color: var(--muted);
            line-height: 1.5;
        }

        .activity-summary-grid {
            display: grid;
            grid-template-columns: repeat(
                auto-fit,
                minmax(230px, 1fr)
            );
            gap: 16px;
        }

        .activity-summary-card {
            padding: 20px;
            border: 1px solid var(--border);
            border-radius: 18px;
            background: var(--surface);
            box-shadow: var(--shadow);
        }

        .activity-summary-card h4 {
            margin: 0 0 5px;
            font-size: 1rem;
        }

        .activity-area {
            display: block;
            margin-bottom: 16px;
            color: var(--primary);
            font-size: 0.82rem;
            font-weight: 800;
        }

        .activity-metrics {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            margin: 0;
        }

        .activity-metrics div {
            padding: 10px;
            border-radius: 11px;
            background: #f2f8f5;
        }

        .activity-metrics dt {
            margin-bottom: 4px;
            color: var(--muted);
            font-size: 0.75rem;
        }

        .activity-metrics dd {
            margin: 0;
            font-size: 0.95rem;
            font-weight: 800;
        }

        .history-card {
            overflow: hidden;
            border: 1px solid var(--border);
            border-radius: 20px;
            background: var(--surface);
            box-shadow: var(--shadow);
        }

        .history-title {
            padding: 22px;
            border-bottom: 1px solid var(--border);
        }

        .history-title h3 {
            margin: 0 0 6px;
        }

        .history-title p {
            margin: 0;
            color: var(--muted);
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 16px;
            border-bottom: 1px solid var(--border);
            text-align: left;
            white-space: nowrap;
        }

        th {
            background: #eef5f2;
            color: #2d453e;
            font-size: 0.85rem;
        }

        td {
            color: #354040;
        }

        tbody tr:hover {
            background: #f4faf7;
        }

        tbody tr:last-child td {
            border-bottom: 0;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 999px;
            background: #e6f7ee;
            color: var(--success);
            font-size: 0.82rem;
            font-weight: 700;
        }

        .empty-state {
            padding: 42px 20px;
            color: var(--muted);
            text-align: center;
        }

        .notice {
            margin-top: 24px;
            padding: 18px;
            border: 1px solid #f1d28b;
            border-radius: 14px;
            background: var(--warning-soft);
            color: var(--warning);
            line-height: 1.5;
        }

        @media (max-width: 800px) {
            .summary-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .activity-summary-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 520px) {
            .top-bar {
                align-items: flex-start;
                flex-direction: column;
            }

            .back-button {
                width: 100%;
            }

            .summary-grid {
                grid-template-columns: 1fr;
            }

            .activity-metrics {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <main class="container">
        @include('partials.consent-guard')
        <nav
            class="top-bar"
            aria-label="Navegación principal"
        >
            <h1 class="brand">Lúmina</h1>

            <a
                class="back-button"
                href="{{ route(auth()->user()->isProfessional() ? 'professional.dashboard' : 'dashboard') }}"
            >
                Volver al panel
            </a>
        </nav>

        <header class="header">
            <h2>
                Progreso de {{ $childProfile->name }}
            </h2>

            <p>
                Aquí puedes revisar los resultados obtenidos durante
                las actividades realizadas y observar cambios entre
                diferentes sesiones.
            </p>

            <span class="profile-stage">
                {{ $childProfile->ageGroupLabel() }}
                · {{ $childProfile->age }} años
            </span>
        </header>

        @include('partials.educational-tracking')
        <p>El resumen usa hasta las 250 sesiones más recientes que coinciden con los filtros.</p>

        @if (!empty($activitySummaries))
        @php $maxSessions = max(1, ...array_column($activitySummaries, 'sessions')); @endphp
        <div class="bar-chart-card">
            <div class="bar-chart-header">
                <h3>Sesiones por actividad</h3>
                <p>Total acumulado por área educativa</p>
            </div>
            <div class="bar-chart" role="img" aria-label="Gráfico de barras: sesiones por actividad">
                @foreach ($activitySummaries as $act)
                    @php
                        $pct     = $maxSessions > 0 ? round($act['sessions'] / $maxSessions * 100) : 0;
                    @endphp
                    <div class="bar-chart-col">
                        <div class="bar-chart-bar" style="height:{{ max(4, $pct * 1.4) }}px" data-value="{{ $act['sessions'] }}" title="{{ $act['name'] }}: {{ $act['sessions'] }} sesiones"></div>
                        <span class="bar-chart-label">{{ Str::words($act['name'], 1, '') }}</span>
                    </div>
                @endforeach
            </div>
            <div class="bar-chart-legend">
                <div class="bar-chart-legend-item">
                    <span class="bar-chart-legend-dot" style="background:var(--primary)"></span>
                    Sesiones registradas
                </div>
            </div>
            <p class="bar-chart-explain">
                El seguimiento muestra hechos observables: cantidad de sesiones, aciertos y tiempo empleado.
                No constituye una evaluación clínica ni diagnóstico.
            </p>
        </div>
        @endif

        <section
            class="summary-grid"
            aria-label="Resumen de actividades"
        >
            <article class="summary-card">
                <span>Sesiones realizadas</span>

                <strong>
                    {{ $summary['sessions'] }}
                </strong>
            </article>

            <article class="summary-card">
                <span>Promedio de aciertos</span>

                <strong>
                    {{ $summary['average_correct'] }}
                </strong>
            </article>

            <article class="summary-card">
                <span>Promedio de errores</span>

                <strong>
                    {{ $summary['average_errors'] }}
                </strong>
            </article>

            <article class="summary-card">
                <span>Tiempo promedio</span>

                <strong>
                    {{ $summary['average_time'] }} s
                </strong>
            </article>

            <article class="summary-card">
                <span>Mejor tiempo</span>

                <strong>
                    {{ $summary['best_time'] ?? 0 }} s
                </strong>
            </article>

            <article class="summary-card">
                <span>Nivel más alto</span>

                <strong>
                    {{ $summary['highest_level'] }}
                </strong>
            </article>
        </section>

        <article
            class="
                insight-card
                insight-card--{{ $insight['type'] }}
            "
        >
            <span class="insight-label">
                Comparación de sesiones
            </span>

            <h3>
                {{ $insight['title'] }}
            </h3>

            <p>
                {{ $insight['message'] }}
            </p>
        </article>

        @if (isset($activityAssignments))
            <section class="history-card">
                <h3>Asignar una actividad educativa</h3>
                @if (session('success'))<p role="status">{{ session('success') }}</p>@endif
                <form id="asignar-actividad" method="POST" action="{{ route('professional.activity-assignments.store', $childProfile) }}">
                    @csrf
                    <p>
                        <label for="activity_code">Actividad</label>
                        <select name="activity_code" id="activity_code" required>
                            @foreach ($activityCatalog as $code => $activity)
                                <option value="{{ $code }}" @selected(old('activity_code') === $code)>{{ $activity['name'] }}</option>
                            @endforeach
                        </select>
                        @error('activity_code')<span role="alert">{{ $message }}</span>@enderror
                        @if (\App\Models\EducationalGameAttempt::available())
                            <label for="target_level">Nivel (opcional)</label>
                            <input type="number" id="target_level" name="target_level" min="1" max="50" value="{{ old('target_level') }}">
                            @error('target_level')<span role="alert">{{ $message }}</span>@enderror
                        @endif
                    </p>
                    <p>
                        <label for="activity_instructions">Indicaciones educativas (opcional)</label>
                        <textarea name="instructions" id="activity_instructions" maxlength="500" rows="3">{{ old('instructions') }}</textarea>
                        @error('instructions')<span role="alert">{{ $message }}</span>@enderror
                    </p>
                    <button type="submit" class="back-button">Asignar</button>
                </form>
                <h3>Asignaciones recientes</h3>
                <ul>
                    @forelse ($activityAssignments as $assignment)
                        <li>
                            {{ $activityCatalog[$assignment->activity_code]['name'] }}
                            · {{ $assignment->wasCompleted() ? 'Completada' : 'Pendiente' }}
                            @unless ($assignment->wasCompleted())
                                <form method="POST" action="{{ route('professional.activity-assignments.withdraw', [$childProfile, $assignment]) }}"
                                    onsubmit="return confirm('¿Retirar esta asignación pendiente?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit">Retirar</button>
                                </form>
                            @endunless
                        </li>
                    @empty
                        <li>Aún no hay asignaciones para este perfil.</li>
                    @endforelse
                </ul>
            </section>
        @endif

        @if ($activitySummaries !== [])
            <section class="activity-summary-section">
                <h3>Resultados por actividad</h3>

                <p class="activity-summary-description">
                    Estos datos resumen el desempeño registrado en
                    cada actividad y no representan una evaluación
                    clínica.
                </p>

                <div class="activity-summary-grid">
                    @foreach ($activitySummaries as $activity)
                        <article class="activity-summary-card">
                            <label for="profile-activity-{{ $activity['code'] }}">Sesiones de {{ $activity['name'] }} · {{ $activity['sessions'] }}</label>
                            <meter id="profile-activity-{{ $activity['code'] }}" min="0" max="{{ max(1, $summary['sessions']) }}" value="{{ $activity['sessions'] }}"></meter>
                            <h4>
                                {{ $activity['name'] }}
                            </h4>

                            <span class="activity-area">
                                {{ $activity['area'] }}
                            </span>

                            <dl class="activity-metrics">
                                <div>
                                    <dt>Sesiones</dt>

                                    <dd>
                                        {{ $activity['sessions'] }}
                                    </dd>
                                </div>

                                <div>
                                    <dt>Nivel máximo</dt>

                                    <dd>
                                        {{
                                            $activity[
                                                'highest_level'
                                            ]
                                        }}
                                    </dd>
                                </div>

                                <div>
                                    <dt>Promedio de aciertos</dt>

                                    <dd>
                                        {{
                                            $activity[
                                                'average_correct'
                                            ]
                                        }}
                                    </dd>
                                </div>

                                <div>
                                    <dt>Promedio de errores</dt>

                                    <dd>
                                        {{
                                            $activity[
                                                'average_errors'
                                            ]
                                        }}
                                    </dd>
                                </div>

                                <div>
                                    <dt>Tiempo promedio</dt>

                                    <dd>
                                        {{
                                            $activity[
                                                'average_time'
                                            ]
                                        }} s
                                    </dd>
                                </div>
                            </dl>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="history-card">
            <div class="history-title">
                <h3>Historial de actividades</h3>

                <p>
                    Se muestran hasta 20 sesiones por página.
                </p>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Actividad</th>
                            <th>Aciertos</th>
                            <th>Errores</th>
                            <th>Intentos</th>
                            <th>Ayudas</th>
                            <th>Tiempo</th>
                            <th>Nivel</th>
                            <th>Versión</th>
                            <th>Estado</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($results as $result)
                            @php
                                $activityName = \App\Services\ActivityCatalog::ITEMS[$result->activity_code]['name'] ?? 'Actividad educativa';

                                $activityGoal = match (
                                    $result->activity_code
                                ) {
                                    'memory-pairs' => 6,
                                    'reading-story' => 5,
                                    default => 4,
                                };
                            @endphp

                            <tr>
                                <td>
                                    {{
                                        $result->created_at
                                            ->timezone(
                                                'America/La_Paz'
                                            )
                                            ->format(
                                                'd/m/Y H:i'
                                            )
                                    }}
                                </td>

                                <td>
                                    {{ $activityName }}
                                </td>

                                <td>{{ $result->correct_answers }} / {{ $result->game_version ? $result->attempts : $activityGoal }}</td>

                                <td>
                                    {{ $result->errors }}
                                </td>

                                <td>
                                    {{ $result->attempts }}
                                </td>
                                <td>{{ $result->hints_used ?? '—' }}</td>

                                <td>
                                    {{
                                        $result->duration_seconds
                                    }} s
                                </td>

                                <td>
                                    {{ $result->level }}
                                </td>
                                <td>{{ $result->game_version ?? 'Demo' }}</td>

                                <td>
                                    <span class="status">
                                        {{ $result->completed ? 'Completada' : 'Intento' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td
                                    colspan="10"
                                    class="empty-state"
                                >
                                    Todavía no existen actividades
                                    registradas para este perfil.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @include('partials.family-pagination', ['pages' => $results])
        </section>

        <aside class="notice">
            Los resultados describen el desempeño observado dentro
            de las actividades de Lúmina. No constituyen una
            evaluación clínica, un diagnóstico ni reemplazan la
            valoración de un profesional.
        </aside>
    </main>
    @include('partials.foxy-widget')
</body>
</html>
