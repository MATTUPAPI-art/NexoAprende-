@extends('auth.layout')

@section('title', $mode)

@section('content')
<style>
    :root {
        --pine:         #176B5B;
        --pine-dark:    #105446;
        --pine-light:   #e6f4ef;
        --forest:       #172522;
        --cream:        #F7F6F0;
        --amber:        #D99A45;
        --amber-soft:   #FFF3D9;
        --ink:          #25342F;
        --muted:        #53635b;
        --white:        #fff;
        --border:       #D7DED4;
        --shadow-sm:    0 2px 8px rgba(23,37,34,.08);
        --shadow-md:    0 8px 32px rgba(23,37,34,.12);
    }

    *, *::before, *::after { box-sizing: border-box; }

    body { background: var(--cream); color: var(--ink); font-family: 'Inter', system-ui, sans-serif; min-height: 100vh; }

    /* ── TOPBAR ─────────────────────────────────── */
    .gp-topbar {
        position: sticky;
        top: 0;
        z-index: 100;
        background: var(--forest);
        padding: 0.75rem 1.5rem;
        display: flex;
        align-items: center;
        gap: 1rem;
        box-shadow: 0 2px 12px rgba(0,0,0,.2);
    }

    .gp-brand { font-size: 1.1rem; font-weight: 800; color: var(--amber); letter-spacing: -0.02em; display: inline-flex; align-items: center; gap: 0.45rem; }
    .gp-brand-logo { width: 26px; height: 26px; object-fit: contain; border-radius: 5px; flex-shrink: 0; }

    .gp-title {
        font-size: 0.95rem;
        font-weight: 600;
        color: rgba(255,255,255,.85);
        margin: 0;
    }

    .lumina-auth .gp-topbar .gp-back {
        margin-left: auto;
        font-size: 0.88rem;
        color: rgba(255,255,255,.75);
        text-decoration: none;
        padding: 0.35rem 0.75rem;
        border-radius: 2rem;
        border: 1px solid rgba(255,255,255,.2);
        transition: all 0.15s;
    }

    .lumina-auth .gp-topbar .gp-back:hover { background: rgba(255,255,255,.1); color: #fff; }

    /* ── MAIN ───────────────────────────────────── */
    .gp-main {
        max-width: 1280px;
        margin: 0 auto;
        padding: 2rem 1.75rem 3rem;
    }

    /* ── PROGRESS BAR ───────────────────────────── */
    .gp-progress {
        margin-bottom: 1.75rem;
    }

    .gp-progress-label {
        display: flex;
        justify-content: space-between;
        font-size: 0.82rem;
        color: var(--muted);
        font-weight: 500;
        margin-bottom: 0.4rem;
    }

    .gp-progress-track {
        height: 6px;
        background: var(--border);
        border-radius: 3px;
        overflow: hidden;
    }

    .gp-progress-fill {
        height: 100%;
        background: linear-gradient(90deg, var(--pine), var(--amber));
        border-radius: 3px;
        transition: width 0.35s ease;
    }

    /* ── CARD ───────────────────────────────────── */
    .gp-card {
        background: var(--white);
        border-radius: 1.25rem;
        box-shadow: var(--shadow-md);
        border: 1px solid var(--border);
        overflow: hidden;
    }

    .gp-card-body {
        padding: 2rem 2rem 1.5rem;
    }

    /* ── PREVIEW STEP ───────────────────────────── */
    .gp-preview-label {
        font-size: 0.8rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: var(--amber);
        margin-bottom: 0.75rem;
    }

    .gp-preview-label::before { content: '👁 '; }

    .gp-preview-text {
        font-size: 1.3rem;
        font-weight: 700;
        color: var(--ink);
        letter-spacing: 0.04em;
        padding: 1.25rem 1.5rem;
        background: var(--amber-soft);
        border-radius: 0.9rem;
        text-align: center;
        margin: 0 0 1.5rem;
        line-height: 1.6;
        border: 2px solid rgba(217,154,69,.35);
    }

    /* ── QUESTION ───────────────────────────────── */
    .gp-question {
        font-size: 1.08rem;
        font-weight: 600;
        color: var(--ink);
        margin: 0 0 1.5rem;
        line-height: 1.5;
    }

    .gp-picture {
        font-size: 4rem;
        text-align: center;
        margin-bottom: 1.25rem;
        line-height: 1;
    }

    /* ── OPTIONS ────────────────────────────────── */
    fieldset {
        border: none;
        padding: 0;
        margin: 0 0 1.25rem;
    }

    fieldset legend {
        font-size: 1.08rem;
        font-weight: 600;
        color: var(--ink);
        margin-bottom: 1.25rem;
        line-height: 1.5;
        padding: 0;
    }

    .gp-option {
        margin-bottom: 0.6rem;
    }

    .gp-option label {
        display: flex;
        align-items: center;
        gap: 0.9rem;
        padding: 0.9rem 1.1rem;
        border-radius: 0.8rem;
        border: 2px solid var(--border);
        background: var(--cream);
        cursor: pointer;
        font-size: 0.98rem;
        font-weight: 500;
        color: var(--ink);
        transition: border-color 0.15s, background 0.15s;
        line-height: 1.4;
    }

    .gp-option label:hover {
        border-color: var(--pine);
        background: var(--pine-light);
    }

    .gp-option input[type="radio"] {
        width: 1.1rem;
        height: 1.1rem;
        accent-color: var(--pine);
        flex-shrink: 0;
        cursor: pointer;
    }

    .gp-option label:has(input[type="radio"]:checked) {
        border-color: var(--pine);
        background: var(--pine-light);
        font-weight: 600;
    }

    /* ── ACTIONS ────────────────────────────────── */
    .gp-actions {
        display: flex;
        gap: 0.75rem;
        flex-wrap: wrap;
        padding: 0 2rem 1.75rem;
    }

    .gp-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.4rem;
        padding: 0.75rem 1.75rem;
        border-radius: 0.75rem;
        font-family: inherit;
        font-size: 0.97rem;
        font-weight: 600;
        cursor: pointer;
        border: 2px solid transparent;
        transition: all 0.15s;
    }

    .gp-btn:focus-visible { outline: 3px solid var(--amber); outline-offset: 2px; }

    .gp-btn-primary {
        background: var(--pine);
        color: #fff;
        border-color: var(--pine);
    }

    .gp-btn-primary:hover { background: var(--pine-dark); border-color: var(--pine-dark); }

    .gp-btn-secondary {
        background: transparent;
        color: var(--pine);
        border-color: var(--pine);
    }

    .gp-btn-secondary:hover { background: var(--pine-light); }

    /* ── FOXY HINT ──────────────────────────────── */
    .gp-hint-wrap {
        margin: 0 2rem 1.5rem;
    }

    .gp-hint-wrap .foxy {
        margin: 0;
        border-left: 3px solid var(--amber);
        background: var(--amber-soft);
        border-radius: 0.75rem;
        padding: 0.9rem 1rem;
        font-size: 0.9rem;
    }

    /* ── RESULT ─────────────────────────────────── */
    .gp-result {
        text-align: center;
        padding: 2.5rem 2rem 2rem;
    }

    .gp-result-icon {
        font-size: 3.5rem;
        margin-bottom: 0.75rem;
        line-height: 1;
    }

    .gp-result h2 {
        font-size: 1.6rem;
        font-weight: 800;
        color: var(--ink);
        margin: 0 0 0.5rem;
    }

    .gp-result-stats {
        font-size: 0.95rem;
        color: var(--muted);
        margin: 0 0 0.4rem;
    }

    .gp-result-hint {
        font-size: 0.88rem;
        color: var(--muted);
        margin: 0 0 2rem;
    }

    .gp-result-actions {
        display: flex;
        gap: 0.75rem;
        justify-content: center;
        flex-wrap: wrap;
    }

    @media (max-width: 540px) {
        .gp-card-body { padding: 1.5rem 1.25rem 1.25rem; }
        .gp-actions { padding: 0 1.25rem 1.5rem; gap: 0.5rem; }
        .gp-result { padding: 2rem 1.25rem 1.5rem; }
        .gp-hint-wrap { margin-left: 1.25rem; margin-right: 1.25rem; }
    }

    /* ── GAME BOARD ─── */
    .gp-board-wrap { margin-block: .75rem; }
    .gp-board-label { font-size: .78rem; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .06em; margin: 0 0 .4rem; }
    .gp-board {
        border-collapse: separate;
        border-spacing: 4px;
        margin: 0 auto;
    }
    .gp-cell {
        min-width: 36px; min-height: 36px;
        padding: .25rem .4rem;
        font-weight: 700; font-size: 1rem; text-align: center;
        background: var(--cream); border: 2px solid var(--border);
        border-radius: .4rem; cursor: pointer;
        transition: background .12s, border-color .12s, transform .1s;
        line-height: 1.4; vertical-align: middle;
        user-select: none;
    }
    .gp-cell:hover { background: var(--pine-light); border-color: var(--pine); }
    .gp-cell:focus-visible { outline: 3px solid var(--amber); outline-offset: 1px; }
    .gp-cell.is-selected { background: var(--pine); border-color: var(--pine-dark); color: #fff; transform: scale(1.08); }
    .gp-options { margin-top: .75rem; }

    @media (max-width: 540px) {
        .gp-card-body { padding: 1.5rem 1.25rem 1.25rem; }
        .gp-actions { padding: 0 1.25rem 1.5rem; gap: 0.5rem; }
        .gp-result { padding: 2rem 1.25rem 1.5rem; }
        .gp-hint-wrap { margin-left: 1.25rem; margin-right: 1.25rem; }
        .gp-cell { min-width: 28px; min-height: 28px; font-size: .88rem; }
    }

    @media (prefers-reduced-motion: reduce) {
        * { transition: none !important; }
    }

    /* ── DARK MODE ──────────────────────────────────── */
    [data-color-mode=dark] body { background: #111c18; color: #dde8e3; }
    [data-color-mode=dark] .gp-card { background: #192620; border-color: rgba(255,255,255,.08); }
    [data-color-mode=dark] .gp-card-body { color: #dde8e3; }
    [data-color-mode=dark] .gp-question,
    [data-color-mode=dark] fieldset legend,
    [data-color-mode=dark] .gp-result h2 { color: #dde8e3; }
    [data-color-mode=dark] .gp-progress-track { background: rgba(255,255,255,.12); }
    [data-color-mode=dark] .gp-progress-label { color: #7a9e8e; }
    [data-color-mode=dark] .gp-result-stats,
    [data-color-mode=dark] .gp-result-hint { color: #7a9e8e; }
    [data-color-mode=dark] .gp-option label {
        background: #1e2e28; border-color: rgba(255,255,255,.12); color: #dde8e3;
    }
    [data-color-mode=dark] .gp-option label:hover {
        background: rgba(23,107,91,.25); border-color: var(--pine);
    }
    [data-color-mode=dark] .gp-option label:has(input[type="radio"]:checked) {
        background: rgba(23,107,91,.25); border-color: var(--pine);
    }
    [data-color-mode=dark] .gp-cell {
        background: #1e2e28; border-color: rgba(255,255,255,.12); color: #dde8e3;
    }
    [data-color-mode=dark] .gp-cell:hover { background: rgba(23,107,91,.25); border-color: var(--pine); }
    [data-color-mode=dark] .gp-preview-text { background: rgba(217,154,69,.12); border-color: rgba(217,154,69,.3); color: #dde8e3; }
    [data-color-mode=dark] .gp-hint-wrap .foxy { background: rgba(217,154,69,.1); }
    [data-color-mode=dark] .gi-field button,
    [data-color-mode=dark] .gi-keys button,
    [data-color-mode=dark] .gi-tiles button {
        background: #1e2e28; border-color: rgba(255,255,255,.12); color: #b5ccbf;
    }
    [data-color-mode=dark] .gi-field button:hover:not(:disabled),
    [data-color-mode=dark] .gi-keys button:hover,
    [data-color-mode=dark] .gi-tiles button:hover {
        background: rgba(23,107,91,.25); border-color: var(--pine);
    }
    [data-color-mode=dark] .gi [data-game-paused] { background: rgba(217,154,69,.1); border-color: rgba(217,154,69,.25); }
    [data-color-mode=dark] .gi [data-game-status]:not(:empty) { background: rgba(23,107,91,.2); color: #8dd4b6; }
    [data-color-mode=dark] .gi-scene { border-color: rgba(23,107,91,.3); }
    [data-color-mode=dark] details summary { color: #7a9e8e; }
    [data-color-mode=dark] .gi-differences-comparison { border-color: rgba(255,255,255,.12); background: #192620; }
    [data-color-mode=dark] .gi-differences-comparison summary { color: #7a9e8e; }
    [data-color-mode=dark] figcaption { color: #7a9e8e; }
</style>
@include('partials.dashboard-background', ['backgroundOwner' => $profile])

@php $luminaLogo = \App\Services\LuminaAssets::path('lumina-logo', 'full'); @endphp
<header class="gp-topbar">
    <span class="gp-brand">@if($luminaLogo)<img class="gp-brand-logo" src="{{ asset($luminaLogo) }}" alt="" aria-hidden="true">@endif Lúmina</span>
    <p class="gp-title">{{ $mode }} · Nivel {{ $run->level }}</p>
    <a href="{{ route('student.games.index', $profile) }}" class="gp-back">← Mapa</a>
</header>

<main class="gp-main">
    @include('partials.foxy-widget')
    @if ($instructions && !$result)<p class="gp-result-hint">{{ $instructions }}</p>@endif

    @if ($result)

        <div class="gp-card">
            <div class="gp-result">
                @if ($result->completed)
                    <div class="gp-result-icon">🏆</div>
                    <h2>Nivel completado</h2>
                    <x-foxy-image size="42" variant="motivated" />
                @else
                    <div class="gp-result-icon">💪</div>
                    <h2>Puedes volver a intentarlo</h2>
                @endif
                <p class="gp-result-stats">{{ $result->correct_answers }} aciertos · {{ $result->errors }} errores · {{ $result->hints_used }} ayudas</p>
                <p class="gp-result-hint">Para completar este nivel se requiere resolver al menos {{ $passing }} % de los desafíos. Las pistas y el tiempo no limitan el avance.</p>
                <div class="gp-result-actions">
                    @if ($nextLevel)
                        <form method="POST" action="{{ route('student.games.start', $profile) }}">
                            @csrf
                            <input type="hidden" name="game" value="{{ $run->game }}">
                            <input type="hidden" name="level" value="{{ $nextLevel }}">
                            <button class="gp-btn gp-btn-primary">Jugar nivel {{ $nextLevel }}</button>
                        </form>
                    @endif
                    @if ((!$run->activity_assignment_id && $freePlay) || $retryAssignment)
                        <form method="POST" action="{{ route('student.games.start', $profile) }}">
                            @csrf
                            <input type="hidden" name="game" value="{{ $run->game }}">
                            <input type="hidden" name="level" value="{{ $run->level }}">
                            <input type="hidden" name="assignment" value="{{ $run->activity_assignment_id }}">
                            <button class="gp-btn gp-btn-secondary">Repetir nivel</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

    @elseif ($round || $card)

        @php $total = count($run->cards); $step = $run->step; @endphp

        <details data-game-stopwatch data-elapsed="{{ max(0, (int) $run->created_at->diffInSeconds(now())) }}">
            <summary>Mostrar cronómetro opcional</summary>
            <p>Tiempo transcurrido <output data-game-time aria-live="off"></output>. Puedes ocultarlo y seguir practicando.</p>
        </details>
        <script>
            (() => {
                const watch = document.querySelector('[data-game-stopwatch]');
                const output = watch.querySelector('[data-game-time]');
                const started = Date.now();
                let ticking;
                function render() {
                    const seconds = Number(watch.dataset.elapsed) + Math.floor((Date.now() - started) / 1000);
                    output.textContent = Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0');
                }
                watch.addEventListener('toggle', () => {
                    clearInterval(ticking);
                    if (watch.open) {
                        render();
                        ticking = setInterval(render, 1000);
                    }
                });
            })();
        </script>

        <div class="gp-progress">
            <div class="gp-progress-label">
                <span data-game-progress>{{ $round ? 'Desafío' : 'Pregunta' }} {{ $step + 1 }} de {{ $total }}</span>
                <span>{{ $mode }}</span>
            </div>
            <div class="gp-progress-track">
                <div class="gp-progress-fill" style="width: {{ round(($step / max(1, $total)) * 100) }}%"></div>
            </div>
        </div>

        @if ($round)
            @include('games.interactive')
        @else
        <div class="gp-card">
            <div class="gp-card-body">
                @if ($card['preview'] && !$run->ready)
                    <p class="gp-preview-label">Observa bien estos elementos</p>
                    <p class="gp-preview-text">{{ $card['preview'] }}</p>
                    <form method="POST" action="{{ route('student.games.step', [$profile, $run]) }}">
                        @csrf
                        <input type="hidden" name="step" value="{{ $step }}">
                        <div class="gp-actions" style="padding: 0 0 0;">
                            <button name="action" value="ready" class="gp-btn gp-btn-primary">Continuar →</button>
                        </div>
                    </form>
                @else
                    <form method="POST" action="{{ route('student.games.step', [$profile, $run]) }}">
                        @csrf
                        <input type="hidden" name="step" value="{{ $step }}">
                        <fieldset>
                            <legend>{{ $card['prompt'] }}</legend>
                            @error('letter')<p role="alert">Escribe una sola letra.</p>@enderror
                            @if (isset($card['picture']))
                                <p class="gp-picture level-picture" role="img" aria-label="{{ $card['picture_description'] }}">{{ $card['picture'] }}</p>
                            @endif
                            @foreach ($card['boards'] ?? [] as $boardIdx => $board)
                                <div class="gp-board-wrap" style="overflow:auto">
                                    @if (count($card['boards']) > 1)<p class="gp-board-label">Tablero {{ $boardIdx + 1 }}</p>@endif
                                    <table class="gp-board" data-board="{{ $boardIdx }}">
                                        <tbody>
                                            @foreach ($board as $rowIdx => $row)
                                                <tr>
                                                    @foreach ($row as $colIdx => $cell)
                                                        <td class="gp-cell" data-coord="{{ $rowIdx }},{{ $colIdx }}" tabindex="0" role="button" aria-label="Fila {{ $rowIdx + 1 }} columna {{ $colIdx + 1 }}: {{ $cell }}">{{ $cell }}</td>
                                                    @endforeach
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endforeach
                            @if (isset($card['hidden_word']))
                                @php
                                    $round  = $card['hidden_word'];
                                    $hidden = array_diff($round['missing'], $round['guesses']);
                                    $wrong  = array_diff($round['guesses'], $round['letters']);
                                @endphp
                                <p aria-label="Palabra con letras ocultas">{{ implode(' ', array_map(fn ($letter) => in_array($letter, $hidden, true) ? '＿' : $letter, $round['letters'])) }}</p>
                                <p>Intentos restantes: {{ $round['limit'] - count($wrong) }}. Letras probadas: {{ implode(', ', $round['guesses']) ?: 'ninguna' }}.</p>
                                <label for="game-letter">Prueba una letra</label>
                                <input id="game-letter" name="letter" type="text" maxlength="1" autocomplete="off" required>
                            @elseif ($card['write_letter'] ?? false)
                                <label for="game-letter">Letra del hueco</label>
                                <input id="game-letter" name="letter" type="text" maxlength="1" autocomplete="off" required>
                            @else
                            <div class="gp-options" id="gp-choices">
                            @foreach ($card['options'] as $index => $option)
                                <div class="gp-option">
                                    <label>
                                        <input type="radio" name="choice" value="{{ $index }}" data-option-coord="{{ $option }}" required>
                                        {{ $option }}
                                    </label>
                                </div>
                            @endforeach
                            </div>
                            @endif
                        </fieldset>
                        <div class="gp-actions">
                            @if (!$run->hinted)
                                <button name="action" value="hint" formnovalidate class="gp-btn gp-btn-secondary">Ver pista</button>
                            @endif
                            <button name="action" value="answer" class="gp-btn gp-btn-primary">Responder</button>
                        </div>
                    </form>
                    @if ($run->hinted)
                        <div class="gp-hint-wrap">
                            <div role="status">
                                <x-foxy :message="trim($card['hint'].' '.($card['preview'] ?? ''))" state="hint" />
                            </div>
                        </div>
                    @endif
                @endif
            </div>
        </div>
        @endif

    @endif

</main>
<script>
(function () {
    // Clickable board cells → auto-select matching radio option
    var cells = document.querySelectorAll('.gp-cell');
    if (!cells.length) return;
    cells.forEach(function (cell) {
        function pick() {
            var coord = cell.dataset.coord;
            var radio = document.querySelector('[data-option-coord="' + coord + '"]');
            if (!radio) return;
            radio.checked = true;
            radio.dispatchEvent(new Event('change', { bubbles: true }));
            cells.forEach(function (c) { c.classList.remove('is-selected'); });
            cell.classList.add('is-selected');
        }
        cell.addEventListener('click', pick);
        cell.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); pick(); }
        });
    });
    // Keep selection in sync if radio chosen via label click
    document.querySelectorAll('[data-option-coord]').forEach(function (r) {
        r.addEventListener('change', function () {
            cells.forEach(function (c) { c.classList.remove('is-selected'); });
            var c = document.querySelector('.gp-cell[data-coord="' + r.dataset.optionCoord + '"]');
            if (c) c.classList.add('is-selected');
        });
    });
})();
</script>
@endsection
