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

    .gp-brand { font-size: 1.1rem; font-weight: 800; color: var(--amber); letter-spacing: -0.02em; }

    .gp-title {
        font-size: 0.95rem;
        font-weight: 600;
        color: rgba(255,255,255,.85);
        margin: 0;
    }

    .gp-back {
        margin-left: auto;
        font-size: 0.88rem;
        color: rgba(255,255,255,.75);
        text-decoration: none;
        padding: 0.35rem 0.75rem;
        border-radius: 2rem;
        border: 1px solid rgba(255,255,255,.2);
        transition: all 0.15s;
    }

    .gp-back:hover { background: rgba(255,255,255,.1); color: #fff; }

    /* ── MAIN ───────────────────────────────────── */
    .gp-main {
        max-width: 680px;
        margin: 0 auto;
        padding: 2rem 1.25rem 3rem;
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

    @media (prefers-reduced-motion: reduce) {
        * { transition: none !important; }
    }
</style>

<header class="gp-topbar">
    <span class="gp-brand">Lúmina</span>
    <p class="gp-title">{{ $mode }} · Nivel {{ $run->level }}</p>
    <a href="{{ route('student.games.index', $profile) }}" class="gp-back">← Mapa</a>
</header>

<main class="gp-main">
    @if ($instructions && !$result)<p class="gp-result-hint">{{ $instructions }}</p>@endif

    @if ($result)

        <div class="gp-card">
            <div class="gp-result">
                @if ($result->completed)
                    <div class="gp-result-icon">🏆</div>
                    <h2>Nivel completado</h2>
                @else
                    <div class="gp-result-icon">💪</div>
                    <h2>Puedes volver a intentarlo</h2>
                @endif
                <p class="gp-result-stats">{{ $result->correct_answers }} aciertos · {{ $result->errors }} errores · {{ $result->hints_used }} ayudas</p>
                <p class="gp-result-hint">Para completar este nivel se requiere al menos {{ $passing }} % de respuestas correctas. Las pistas y el tiempo no limitan el avance.</p>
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

    @elseif ($card)

        @php($total = count($run->cards))
        @php($step = $run->step)

        <div class="gp-progress">
            <div class="gp-progress-label">
                <span>Pregunta {{ $step + 1 }} de {{ $total }}</span>
                <span>{{ $mode }}</span>
            </div>
            <div class="gp-progress-track">
                <div class="gp-progress-fill" style="width: {{ round(($step / max(1, $total)) * 100) }}%"></div>
            </div>
        </div>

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
                            @if (isset($card['picture']))
                                <p class="gp-picture level-picture" role="img" aria-label="{{ $card['picture_description'] }}">{{ $card['picture'] }}</p>
                            @endif
                            @foreach ($card['options'] as $index => $option)
                                <div class="gp-option">
                                    <label>
                                        <input type="radio" name="choice" value="{{ $index }}" required>
                                        {{ $option }}
                                    </label>
                                </div>
                            @endforeach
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

</main>
@endsection
