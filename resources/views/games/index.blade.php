@extends('auth.layout')

@section('title', 'Juegos educativos')

@section('content')
<style>
    @import url('https://fonts.googleapis.com/css2?family=Nunito+Sans:opsz,wght@6..12,400;6..12,600;6..12,700;6..12,800&display=swap');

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
        --shadow-md:    0 8px 28px rgba(23,37,34,.1);
    }

    *, *::before, *::after { box-sizing: border-box; }

    body { background: var(--cream); color: var(--ink); font-family: 'Nunito Sans', 'Inter', system-ui, sans-serif; }

    /* ── TOPBAR ──────────────────────────────────────────────── */
    .gm-topbar {
        position: sticky; top: 0; z-index: 100;
        background: var(--forest);
        padding: 0.75rem 1.5rem;
        display: flex; align-items: center; gap: 1rem;
        box-shadow: 0 2px 12px rgba(0,0,0,.2);
    }
    .gm-brand { font-size: 1.1rem; font-weight: 800; color: var(--amber); letter-spacing: -0.02em; text-decoration: none; display: inline-flex; align-items: center; gap: 0.45rem; }
    .gm-brand-logo { width: 26px; height: 26px; object-fit: contain; border-radius: 5px; flex-shrink: 0; }
    .gm-topbar h1 { font-size: 0.95rem; font-weight: 600; color: rgba(255,255,255,.8); margin: 0; }
    .lumina-auth .gm-back {
        margin-left: auto; font-size: 0.88rem; color: rgba(255,255,255,.75);
        text-decoration: none; padding: 0.35rem 0.75rem; border-radius: 2rem;
        border: 1px solid rgba(255,255,255,.2); transition: all 0.15s;
    }
    .gm-back:hover { background: rgba(255,255,255,.1); color: #fff; }

    /* ── 2-COLUMN LAYOUT ─────────────────────────────────────── */
    .gm-layout {
        display: grid;
        grid-template-columns: 260px 1fr;
        min-height: calc(100vh - 54px);
        align-items: start;
    }

    /* ── SIDEBAR ─────────────────────────────────────────────── */
    .gm-sidebar {
        position: sticky; top: 54px;
        height: calc(100vh - 54px); overflow-y: auto;
        padding: 1.5rem 1rem 2rem;
        border-right: 1px solid var(--border);
        background: white;
        display: flex; flex-direction: column; gap: 1rem;
    }
    .gm-sidebar-hint { font-size: 0.84rem; color: var(--muted); margin: 0; line-height: 1.55; }

    .gm-area-tabs { display: flex; flex-direction: column; gap: 0.25rem; }

    .gm-area-tab {
        display: block; padding: 0.6rem 0.9rem; border-radius: 0.6rem;
        background: transparent; border: 1.5px solid transparent;
        color: var(--ink); font-size: 0.88rem; font-weight: 600;
        text-decoration: none; transition: all 0.15s;
    }
    .gm-area-tab:hover, .gm-area-tab:focus-visible {
        border-color: var(--pine); background: var(--pine-light); color: var(--pine-dark); outline: none;
    }
    .gm-area-tab--active {
        border-color: var(--pine) !important; background: var(--pine-light) !important;
        color: var(--pine-dark) !important; font-weight: 700;
    }

    /* ── MAIN PANEL ──────────────────────────────────────────── */
    .gm-panel { min-width: 0; padding: 0 0 2rem; }

    /* ── GAME SECTIONS ───────────────────────────────────────── */
    .gm-sections { padding: 1.5rem 1.75rem 1rem; display: flex; flex-direction: column; gap: 2rem; }

    .gm-section {
        background: var(--white); border-radius: 1.25rem;
        box-shadow: var(--shadow-sm); border: 1px solid var(--border); overflow: hidden;
    }
    .gm-section-header {
        padding: 1.25rem 1.5rem 1rem; display: flex; align-items: flex-start;
        gap: 1rem; flex-wrap: wrap; border-bottom: 1px solid var(--border);
    }
    .gm-section-title { flex: 1; }
    .gm-section-title h2 { margin: 0 0 0.25rem; font-size: 1.15rem; font-weight: 700; color: var(--ink); }
    .gm-section-title p { margin: 0; font-size: 0.88rem; color: var(--muted); }
    .gm-section-title .gm-paused { margin-top: 0.4rem; font-size: 0.84rem; color: var(--amber); font-weight: 600; }

    .gm-progress-bar {
        display: flex; align-items: center; gap: 0.75rem;
        padding: 0.75rem 1.5rem 1rem; background: var(--cream); border-bottom: 1px solid var(--border);
    }
    .gm-progress-track { flex: 1; height: 7px; background: var(--border); border-radius: 4px; overflow: hidden; }
    .gm-progress-fill {
        height: 100%; background: linear-gradient(90deg, var(--pine), var(--amber));
        border-radius: 4px; transition: width 0.4s ease;
    }
    .gm-progress-label { font-size: 0.82rem; font-weight: 600; color: var(--muted); white-space: nowrap; }

    /* ── LEVEL PATH (connected circular nodes) ──────────────── */
    .level-map {
        list-style: none; margin: 0; padding: 1.25rem 1.5rem 1.75rem;
        display: flex; flex-wrap: wrap; gap: 0.9rem; align-items: center;
        position: relative;
    }

    /* Each level node: circle */
    .level-map > li:not(.level-world-header) {
        width: 68px; height: 68px; border-radius: 50%;
        border: 3px solid var(--border); background: #f0f0ec;
        display: flex; flex-direction: column; align-items: center; justify-content: center;
        gap: 1px; min-height: 0; padding: 4px; text-align: center;
        position: relative; flex-shrink: 0; overflow: hidden;
        transition: transform 0.18s, box-shadow 0.18s;
    }

    /* Horizontal connector after each node (before the next sibling) */
    .level-map > li:not(.level-world-header) + li:not(.level-world-header)::before {
        content: ''; position: absolute; right: 100%; top: 50%;
        width: 0.9rem; height: 3px; background: var(--border);
        transform: translateY(-50%); border-radius: 2px; z-index: 0;
    }

    /* ── STATE: AVAILABLE ── */
    .level-map > li.level-available {
        border-color: var(--amber);
        background: linear-gradient(145deg, #ffd878 0%, var(--amber) 100%);
        box-shadow: 0 0 0 5px rgba(217,154,69,.22), 0 4px 18px rgba(217,154,69,.28);
        animation: level-pulse 2.4s ease-in-out infinite;
        transform-origin: center;
    }
    .level-map > li.level-available + li.level-available::before,
    .level-map > li.level-done + li.level-available::before { background: var(--amber); }

    @keyframes level-pulse {
        0%, 100% { box-shadow: 0 0 0 5px rgba(217,154,69,.22), 0 4px 18px rgba(217,154,69,.28); }
        50%       { box-shadow: 0 0 0 8px rgba(217,154,69,.12), 0 6px 24px rgba(217,154,69,.35); }
    }
    @media (prefers-reduced-motion: reduce) {
        .level-map > li.level-available { animation: none; }
    }

    /* ── STATE: DONE ── */
    .level-map > li.level-done {
        border-color: var(--pine);
        background: linear-gradient(145deg, #3bbd9a 0%, var(--pine-dark) 100%);
    }
    .level-map > li.level-done + li:not(.level-world-header)::before { background: var(--pine); opacity: 0.6; }

    /* ── STATE: LOCKED ── */
    .level-map > li.level-locked { cursor: default; }

    /* Level number text */
    .level-map > li:not(.level-world-header) > span {
        font-size: 0.72rem; font-weight: 800; color: var(--ink);
        line-height: 1.2; pointer-events: none;
    }
    .level-map > li.level-available > span { color: #fff; text-shadow: 0 1px 3px rgba(0,0,0,.18); }
    .level-map > li.level-done > span { color: #fff; text-shadow: 0 1px 3px rgba(0,0,0,.2); }
    .level-map > li.level-locked > span { color: var(--muted); }

    /* Status icon via ::after */
    .level-map > li.level-available::after { content: '★'; font-size: 0.65rem; color: rgba(255,255,255,.85); display: block; line-height: 1; }
    .level-map > li.level-done::after     { content: '✓'; font-size: 0.75rem; font-weight: 900; color: rgba(255,255,255,.9); display: block; line-height: 1; }

    /* Hide detail text (small) in circle mode */
    .level-map > li:not(.level-world-header) > small { display: none; }

    /* Button/form overlay inside circle */
    .level-map > li:not(.level-world-header) > form {
        position: absolute; inset: 0; margin: 0; display: flex;
        align-items: center; justify-content: center;
    }

    .level-btn {
        position: absolute; inset: 0; width: 100%; height: 100%;
        border-radius: 50%; border: none; background: transparent;
        cursor: pointer; font-family: inherit; font-size: 0.72rem;
        font-weight: 700; color: transparent; padding: 0;
        display: flex; align-items: center; justify-content: center;
        text-decoration: none; transition: background 0.15s, color 0.12s;
    }

    .level-map > li.level-available:hover > form .level-btn,
    .level-map > li.level-done:hover > form .level-btn,
    .level-map > li.level-available:hover > .level-btn,
    .level-map > li.level-done:hover > .level-btn {
        background: rgba(0,0,0,.3); color: #fff;
    }

    .level-map > li.level-available .level-btn:focus-visible,
    .level-map > li.level-done .level-btn:focus-visible {
        outline: 3px solid var(--amber); outline-offset: 3px; color: #fff; background: rgba(0,0,0,.3);
    }

    /* World-header: full-width separator in flex */
    .level-world-header {
        flex-basis: 100%; width: 100%; background: none !important; border: none !important;
        padding: 0.75rem 0 0.2rem !important; min-height: 0 !important; border-radius: 0 !important;
        display: flex; align-items: center; gap: 0.75rem;
    }
    .level-world-header:first-child { padding-top: 0 !important; }

    /* ── HISTORY ─────────────────────────────────────────────── */
    .gm-history { padding: 0 1.75rem 2rem; }
    .gm-history-card {
        background: var(--white); border-radius: 1.25rem; border: 1px solid var(--border);
        box-shadow: var(--shadow-sm); padding: 1.25rem 1.5rem;
    }
    .gm-history-card h2 { margin: 0 0 0.9rem; font-size: 1rem; font-weight: 700; color: var(--ink); text-transform: uppercase; letter-spacing: 0.04em; }
    .gm-history-card ul { list-style: none; padding: 0; margin: 0; }
    .gm-history-card li { padding: 0.5rem 0; border-bottom: 1px solid var(--border); font-size: 0.88rem; color: var(--muted); }
    .gm-history-card li:last-child { border-bottom: none; }

    .gm-nav-bottom { padding: 0 1.75rem 1rem; }
    .gm-nav-bottom a { color: var(--pine); font-size: 0.9rem; font-weight: 500; text-decoration: none; }
    .gm-nav-bottom a:hover { text-decoration: underline; }

    /* ── WORLD HEADERS ───────────────────────────────────────── */
    .level-world-header {
        grid-column: 1 / -1; background: none; border: none; padding: 0.9rem 0 0.3rem;
        min-height: auto; opacity: 1; display: flex; align-items: center; gap: 0.75rem;
    }
    .level-world-header:first-child { padding-top: 0; }
    .world-badge {
        font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.1em;
        padding: 0.2rem 0.7rem; border-radius: 2rem; background: var(--forest);
        color: var(--amber); white-space: nowrap; flex-shrink: 0;
    }
    .world-name { font-size: 0.84rem; font-weight: 700; color: var(--ink); flex-shrink: 0; }
    .level-world-header::after { content: ''; flex: 1; height: 1px; background: var(--border); min-width: 1rem; }
    .level-world-header.world-done .world-badge { background: var(--pine); color: #fff; }
    .level-world-header.world-locked .world-badge { background: var(--border); color: var(--muted); }
    .level-world-header.world-locked .world-name { color: var(--muted); }

    /* ── WORLD BANNER ────────────────────────────────────────── */
    .gm-world-banner {
        height: 110px; width: 100%; background-size: cover; background-position: center top;
        background-color: var(--pine-light); position: relative;
    }
    .gm-world-banner::after {
        content: ''; position: absolute; inset: 0;
        background: linear-gradient(to bottom, transparent 50%, rgba(255,255,255,.85) 100%);
    }

    /* ── RESPONSIVE ──────────────────────────────────────────── */
    @media (max-width: 768px) {
        .gm-layout { grid-template-columns: 1fr; }
        .gm-sidebar {
            position: static; height: auto; border-right: none;
            border-bottom: 1px solid var(--border); padding: 1rem 1rem 0.75rem;
        }
        .gm-area-tabs { flex-direction: row; flex-wrap: wrap; gap: 0.4rem; }
        .gm-area-tab { display: inline-block; padding: 0.4rem 0.9rem; border-radius: 2rem; border: 1.5px solid var(--border); }
        .gm-sections, .gm-history, .gm-nav-bottom { padding-left: 1rem; padding-right: 1rem; }
        .level-map { gap: 0.55rem; padding: 0.9rem 1rem; }
        .level-map > li:not(.level-world-header) { width: 58px; height: 58px; }
        .level-map > li:not(.level-world-header) + li:not(.level-world-header)::before { width: 0.55rem; }
        .gm-topbar { padding: 0.65rem 1rem; }
        .gm-world-banner { height: 80px; }
    }

    @media (max-width: 480px) {
        .gm-topbar h1 { display: none; }
    }

    @media (prefers-reduced-motion: reduce) { * { transition: none !important; } }

    /* ── DARK MODE ──────────────────────────────────────────────── */
    [data-color-mode=dark] body { background: #111c18; color: #dde8e3; }
    [data-color-mode=dark] .gm-sidebar {
        background: #192620; border-color: rgba(255,255,255,.08);
    }
    [data-color-mode=dark] .gm-sidebar-hint { color: #7a9e8e; }
    [data-color-mode=dark] .gm-area-tab { color: #b5ccbf; }
    [data-color-mode=dark] .gm-area-tab:hover,
    [data-color-mode=dark] .gm-area-tab:focus-visible {
        background: rgba(23,107,91,.28); border-color: var(--pine); color: #8dd4b6; outline: none;
    }
    [data-color-mode=dark] .gm-area-tab--active {
        background: rgba(23,107,91,.28) !important; border-color: var(--pine) !important; color: #8dd4b6 !important;
    }
    [data-color-mode=dark] .gm-section { background: #192620; border-color: rgba(255,255,255,.07); }
    [data-color-mode=dark] .gm-section-header { border-color: rgba(255,255,255,.07); }
    [data-color-mode=dark] .gm-section-title h2 { color: #dde8e3; }
    [data-color-mode=dark] .gm-section-title p { color: #7a9e8e; }
    [data-color-mode=dark] .gm-section-title .gm-paused { color: var(--amber); }
    [data-color-mode=dark] .gm-progress-bar { background: rgba(255,255,255,.04); border-color: rgba(255,255,255,.07); }
    [data-color-mode=dark] .gm-progress-track { background: rgba(255,255,255,.1); }
    [data-color-mode=dark] .gm-progress-label { color: #7a9e8e; }
    /* Level nodes */
    [data-color-mode=dark] .level-map > li:not(.level-world-header) {
        background: #243229; border-color: rgba(255,255,255,.12);
    }
    [data-color-mode=dark] .level-map > li:not(.level-world-header) + li:not(.level-world-header)::before {
        background: rgba(255,255,255,.12);
    }
    [data-color-mode=dark] .level-map > li:not(.level-world-header) > span { color: #b5ccbf; }
    [data-color-mode=dark] .level-map > li.level-locked { opacity: 1; }
    [data-color-mode=dark] .level-map > li.level-locked > span { color: #a0b1a9; }
    [data-color-mode=dark] .level-map > li.level-available > span,
    [data-color-mode=dark] .level-map > li.level-done > span { color: #fff; }
    /* World headers */
    [data-color-mode=dark] .world-name { color: #b5ccbf; }
    [data-color-mode=dark] .level-world-header::after { background: rgba(255,255,255,.1); }
    [data-color-mode=dark] .level-world-header.world-locked .world-name { color: #a0b1a9; }
    /* History */
    [data-color-mode=dark] .gm-history-card { background: #192620; border-color: rgba(255,255,255,.07); }
    [data-color-mode=dark] .gm-history-card h2 { color: #dde8e3; }
    [data-color-mode=dark] .gm-history-card li { color: #7a9e8e; border-color: rgba(255,255,255,.06); }
    [data-color-mode=dark] .gm-nav-bottom a { color: #8dd4b6; }
</style>
@include('partials.dashboard-background', ['backgroundOwner' => $profile])

@php $luminaLogo = \App\Services\LuminaAssets::path('lumina-logo', 'full'); @endphp
<header class="gm-topbar">
    <span class="gm-brand">@if($luminaLogo)<img class="gm-brand-logo" src="{{ asset($luminaLogo) }}" alt="" aria-hidden="true">@endif Lúmina</span>
    <h1>Juegos educativos</h1>
    <a href="{{ $returnUrl }}" class="gm-back">← Volver</a>
</header>

<div class="gm-layout">
    <aside class="gm-sidebar">
        <p class="gm-sidebar-hint">Completa los niveles en orden para desbloquear el siguiente. Puedes repetir, usar pistas y jugar a tu ritmo.</p>
        <nav class="gm-area-tabs" aria-label="Áreas educativas">
            @foreach ($games as $code => $game)
                <a class="gm-area-tab" href="#{{ $code }}" data-target="{{ $code }}">{{ $game['area'] }}</a>
            @endforeach
        </nav>
    </aside>

    <div class="gm-panel">
        <div class="gm-sections">
            @php
            $gameCoverMap = [
                'attention-dogs'  => 'game-cover-attention',
                'spot-differences'=> 'game-cover-differences',
                'memory-pairs'    => 'game-cover-memory',
                'reading-story'   => 'game-cover-reading',
                'word-search'     => 'game-cover-word-search',
                'word-guess'      => 'game-cover-hangman',
            ];
            @endphp
            @foreach ($games as $code => $game)
                @php
                    $available    = $next[$code] ?? 1;
                    $enabled      = (bool) ($settings->get($code)?->enabled ?? true);
                    $doneCount    = count($completed[$code] ?? []);
                    $worldImgPath = \App\Services\LuminaAssets::path($gameCoverMap[$code] ?? '', 'full');
                @endphp
                <section class="gm-section" id="{{ $code }}">
                    @if ($worldImgPath)
                        <div class="gm-world-banner" role="img" aria-label="Ilustración del mundo de {{ $game['area'] }}"
                             style="background-image:url('{{ asset($worldImgPath) }}')"></div>
                    @endif
                    <div class="gm-section-header">
                        <div class="gm-section-title">
                            <h2>{{ $game['area'] }}</h2>
                            @if ($settings->get($code)?->guidance)
                                <p>{{ $settings->get($code)->guidance }}</p>
                            @endif
                            @unless ($enabled)
                                <p class="gm-paused">Juego libre en pausa. Las tareas asignadas siguen disponibles.</p>
                            @endunless
                        </div>
                    </div>
                    <div class="gm-progress-bar" aria-hidden="true">
                        <div class="gm-progress-track">
                            <div class="gm-progress-fill" style="width: {{ $doneCount * 2 }}%"></div>
                        </div>
                        <span class="gm-progress-label">{{ $doneCount }} de 50 niveles</span>
                    </div>
                    <ol class="level-map" aria-label="Mapa de niveles de {{ $game['area'] }}">
                        @for ($level = 1; $level <= \App\Services\EducationalLevels::MAX_LEVEL; $level++)
                            @if (($level - 1) % 10 === 0)
                                <li class="level-world-header" aria-hidden="true">
                                    <span class="world-badge">Mundo {{ (int)(($level - 1) / 10) + 1 }}</span>
                                    <span class="world-name">{{ (['El Inicio', 'La Aventura', 'El Reto', 'La Prueba', 'La Cima'])[(int)(($level - 1) / 10)] }}</span>
                                </li>
                            @endif
                            @php
                                $done       = in_array($level, $completed[$code] ?? []);
                                $playable   = $enabled && ($levelAvailability[$code][$level] ?? true);
                                $status     = $done ? 'Completado' : (!$playable ? 'En pausa' : ($level === $available ? 'Disponible' : 'Bloqueado'));
                                $stateClass = $done ? 'level-done' : ($playable && $level === $available ? 'level-available' : 'level-locked');
                            @endphp
                            <li data-level="{{ $level }}" data-level-state="{{ $status }}" class="{{ $stateClass }}">
                                <span>Nivel {{ $level }} · {{ $status }}</span>
                                <small>{{ \App\Services\InteractiveGameBoards::mode($code, $level) }}</small>
                                @if ($run = $openRuns[$code][$level] ?? null)
                                    <a class="level-btn" href="{{ route('student.games.show', [$profile, $run]) }}">Continuar nivel {{ $level }}</a>
                                @elseif ($playable && ($done || $level === $available))
                                    <form method="POST" action="{{ route('student.games.start', $profile) }}">
                                        @csrf
                                        <input type="hidden" name="game" value="{{ $code }}">
                                        <input type="hidden" name="level" value="{{ $level }}">
                                        <button class="level-btn" aria-label="{{ $done ? 'Repetir' : 'Jugar' }} nivel {{ $level }} de {{ $game['area'] }}">{{ $done ? 'Repetir' : 'Jugar' }}</button>
                                    </form>
                                @endif
                            </li>
                        @endfor
                    </ol>
                </section>
            @endforeach
        </div>

        <div class="gm-history">
            <div class="gm-history-card">
                <h2>Intentos anteriores</h2>
                <ul>
                    @forelse ($progress as $result)
                        <li>{{ $games[$result->activity_code]['area'] }} · Nivel {{ $result->level }} · {{ $result->correct_answers }} aciertos, {{ $result->errors }} errores, {{ $result->hints_used }} ayudas</li>
                    @empty
                        <li>Aún no hay intentos registrados.</li>
                    @endforelse
                </ul>
                @include('partials.family-pagination', ['pages' => $progress])
            </div>
        </div>

        <div class="gm-nav-bottom">
            <a href="{{ $returnUrl }}">← Volver al panel</a>
        </div>
    </div>
</div>
<script>
    (() => {
        const tabs = Array.from(document.querySelectorAll('.gm-area-tab[data-target]'));
        const sections = Array.from(document.querySelectorAll('.gm-section'));
        if (!tabs.length || !sections.length) return;

        function showTab(code) {
            sections.forEach(s => { s.hidden = s.id !== code; });
            tabs.forEach(t => { t.classList.toggle('gm-area-tab--active', t.dataset.target === code); });
            try { localStorage.setItem('lumina.gameTab', code); } catch (_) {}
        }

        tabs.forEach(tab => {
            tab.addEventListener('click', e => {
                e.preventDefault();
                showTab(tab.dataset.target);
            });
        });

        let initial = null;
        try { initial = localStorage.getItem('lumina.gameTab'); } catch (_) {}
        const hash = location.hash.slice(1);
        const target = (hash && sections.some(s => s.id === hash)) ? hash
            : (initial && sections.some(s => s.id === initial)) ? initial
            : sections[0]?.id;
        if (target) showTab(target);
    })();
</script>
@endsection
