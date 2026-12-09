@vite('resources/js/interactive-games.js')
@php $garden = \App\Services\LuminaAssets::path('world-attention'); @endphp
<style>
    /* ─── INTERACTIVE GAME CONTAINER ─── */
    .gi { padding: clamp(.9rem, 4vw, 1.75rem); }
    .gi h2 { margin: 0 0 1rem; font-size: clamp(1.05rem, 3vw, 1.3rem); font-weight: 700; color: var(--ink); line-height: 1.4; }
    .gi [hidden] { display: none !important; }

    .gi-differences-gallery { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
    @media (max-width: 600px) { .gi-differences-gallery { grid-template-columns: 1fr; } }
    .gi-differences-gallery figure { margin: 0; }
    .gi-differences-gallery figcaption { text-align: center; margin-top: .25rem; font-size: .88rem; color: var(--muted); }
    .gi-differences-canvas { position: relative; aspect-ratio: 4 / 3; background: var(--forest); border-radius: .75rem; overflow: hidden; }
    .gi-differences-canvas img, .gi-differences-canvas svg { position: absolute; inset: 0; width: 100%; height: 100%; }
    .gi-differences-canvas img { object-fit: contain; cursor: crosshair; touch-action: pan-y pinch-zoom; }
    .gi-differences-canvas svg { pointer-events: none; }
    .gi-differences-canvas circle { fill: none; stroke: white; stroke-width: 4; paint-order: stroke; filter: drop-shadow(0 0 4px #172522); }
    .gi-differences-comparison { padding: .65rem; border: 1px solid var(--border); border-radius: .6rem; }
    .gi-differences-comparison summary { cursor: pointer; font-weight: 700; }
    .gi-differences-comparison ul { list-style: none; padding: 0; align-items: center; }

    /* ─── PAUSE CONTROLS ─── */
    .gi [data-game-pause] { margin-bottom: .75rem; }
    .gi [data-game-paused] { padding: .65rem 1rem; border-radius: .75rem; background: var(--amber-soft); color: var(--ink); font-size: .92rem; border: 1px solid rgba(217,154,69,.35); }

    /* ─── STATUS ─── */
    .gi [data-game-status]:not(:empty) {
        margin-top: .5rem; padding: .5rem .85rem; border-radius: .6rem;
        background: var(--pine-light); color: var(--pine-dark);
        font-size: .88rem; font-weight: 600;
    }

    /* ─── BASE GRID (FIELD) ─── */
    .gi-field {
        display: grid;
        gap: clamp(.2rem, 1vw, .4rem);
        grid-template-columns: repeat(var(--gi-cols, 4), minmax(0, 1fr));
        margin-block: .65rem;
    }

    /* ─── GENERIC BUTTONS (field + keys + tiles) ─── */
    .gi-field button,
    .gi-keys button,
    .gi-tiles button {
        padding: clamp(.3rem, 1.5vw, .45rem);
        min-height: clamp(2.4rem, 7vw, 3rem);
        font-family: inherit;
        font-size: clamp(.88rem, 2.5vw, 1.05rem);
        font-weight: 600;
        color: var(--pine-dark);
        background: var(--cream);
        border: 1.5px solid var(--border);
        border-radius: .55rem;
        cursor: pointer;
        transition: background .12s, border-color .12s, transform .1s, box-shadow .1s;
        line-height: 1.2;
        touch-action: manipulation;
    }
    .gi-field button:hover:not(:disabled),
    .gi-keys button:hover,
    .gi-tiles button:hover {
        background: var(--pine-light);
        border-color: var(--pine);
        box-shadow: 0 2px 6px rgba(23,107,91,.12);
    }
    .gi button:focus-visible { outline: 3px solid var(--pine); outline-offset: 2px; }
    .gi button:disabled { cursor: default; opacity: .6; }

    /* ─── MARKED (found/matched) ─── */
    .gi-field button[data-mark="true"] {
        background: var(--pine);
        color: var(--white);
        border-color: var(--pine-dark);
        box-shadow: inset 0 1px 2px rgba(0,0,0,.12);
    }

    /* ─── PENDING (selected / path preview) ─── */
    .gi-field button[data-pending="true"] {
        background: var(--amber-soft);
        border-color: var(--amber);
        color: var(--ink);
        box-shadow: 0 0 0 2px rgba(217,154,69,.28);
        transform: scale(1.04);
    }

    /* ─── MEMORY CARDS ─── */
    .gi-field--memory button {
        min-height: clamp(3rem, 10vw, 4.2rem);
        font-size: clamp(1.4rem, 4vw, 2rem);
        border-radius: .75rem;
        display: flex; align-items: center; justify-content: center;
        position: relative;
    }
    .gi-field--memory button span { pointer-events: none; }
    .gi-field--memory button[data-mark="true"] {
        background: linear-gradient(135deg, var(--pine), #2a9478);
        border-color: var(--pine-dark);
        font-size: 1.5rem;
        box-shadow: 0 4px 12px rgba(23,107,91,.2);
    }
    .gi-field--memory button[data-pending="true"] {
        background: var(--amber-soft);
        border-color: var(--amber);
        transform: scale(1.06);
        box-shadow: 0 4px 14px rgba(217,154,69,.3);
    }

    /* ─── WORD SEARCH ─── */
    .gi-field--search {
        gap: clamp(.1rem, .5vw, .18rem);
        touch-action: none;
        user-select: none;
        max-width: min(600px, 100%);
    }
    .gi-field--search button {
        min-height: clamp(1.8rem, 5.5vw, 2.9rem);
        padding: 0;
        font-size: clamp(.82rem, 2.2vw, 1.05rem);
        font-weight: 800;
        border-radius: .4rem;
        letter-spacing: .03em;
    }
    .gi-field--search button[data-mark="true"] {
        background: var(--pine);
        color: white;
        border-color: var(--pine-dark);
    }

    /* ─── SCENE (Attention / Spot Differences) ─── */
    .gi-scene {
        margin: .65rem 0;
        padding: .75rem;
        background-color: var(--pine-light);
        background-image: var(--gi-scene);
        background-position: center;
        background-size: cover;
        border-radius: .9rem;
        border: 1.5px solid rgba(23,107,91,.2);
        box-shadow: 0 4px 16px rgba(23,37,34,.1);
    }
    .gi-scene h3 {
        color: var(--forest);
        background: rgba(247,246,240,.92);
        width: fit-content;
        padding: .2rem .6rem;
        border-radius: .4rem;
        font-size: .9rem;
        margin: 0 0 .5rem;
    }
    .gi-scene .gi-field { gap: .2rem; }
    .gi-scene button {
        min-height: clamp(2.6rem, 8vw, 3.8rem);
        font-size: clamp(1.2rem, 3vw, 1.6rem);
        background: rgba(247,246,240,.82);
        backdrop-filter: blur(2px);
        border-radius: .55rem;
    }
    .gi-scene button[data-empty="true"]:not([data-mark="true"]) {
        background: transparent;
        border-style: dashed;
        border-color: rgba(255,255,255,.4);
    }

    /* ─── KEYBOARD (word-guess) ─── */
    .gi-keys {
        display: flex;
        flex-wrap: wrap;
        gap: .35rem;
        margin-block: .75rem;
    }
    .gi-keys button {
        min-width: clamp(2.2rem, 6vw, 2.9rem);
        min-height: clamp(2.2rem, 6vw, 2.9rem);
        padding: 0;
        border-radius: .5rem;
        font-size: clamp(.88rem, 2vw, 1rem);
        font-weight: 800;
    }

    /* ─── TILES (letters guessed) ─── */
    .gi-tiles {
        display: flex;
        flex-wrap: wrap;
        gap: .4rem;
        margin-block: .75rem;
    }
    .gi-tiles button {
        min-width: 2rem;
        padding: .2rem .6rem;
        font-size: 1.05rem;
        border-radius: .45rem;
    }

    /* ─── CONTROLS STRIP ─── */
    .gi-controls {
        display: flex;
        flex-wrap: wrap;
        gap: .4rem;
        margin-block: .75rem;
    }

    /* ─── WORD DISPLAY (hanging letters) ─── */
    .gi-word {
        letter-spacing: .22em;
        font-size: clamp(1.3rem, 4vw, 1.65rem);
        font-weight: 800;
        overflow-wrap: anywhere;
        text-align: center;
        padding: .5rem 0;
        color: var(--ink);
    }

    /* ─── TEXT INPUT ─── */
    .gi-input {
        width: 100%;
        max-width: 28rem;
        padding: .55rem .8rem;
        border-radius: .65rem;
        border: 1.5px solid var(--border);
        font: inherit;
        font-size: 1rem;
        background: var(--cream);
        color: var(--ink);
        transition: border-color .15s;
    }
    .gi-input:focus { border-color: var(--pine); outline: none; }

    /* ─── STAGE: infantil — bigger, warmer ─── */
    .gi[data-stage="infantil"] .gi-field button,
    .gi[data-stage="infantil"] .gi-keys button {
        min-height: clamp(2.9rem, 9vw, 3.6rem);
        font-size: clamp(1rem, 3vw, 1.2rem);
        border-radius: .7rem;
        border-width: 2px;
    }
    .gi[data-stage="infantil"] .gi-field--memory button {
        min-height: clamp(3.5rem, 11vw, 4.8rem);
        font-size: clamp(1.6rem, 5vw, 2.3rem);
    }
    .gi[data-stage="infantil"] h2 { font-size: clamp(1.1rem, 3.5vw, 1.4rem); }

    /* ─── STAGE: adolescente — compact, sharper ─── */
    .gi[data-stage="adolescente"] .gi-field button { font-size: clamp(.82rem, 2vw, .95rem); }
    .gi[data-stage="adolescente"] .gi-word { font-size: clamp(1.5rem, 4vw, 1.9rem); }

    @media (prefers-reduced-motion: reduce) {
        .gi button { transition: none; }
        .gi-field button[data-pending="true"] { transform: none; }
        .gi-field--memory button[data-pending="true"] { transform: none; }
    }
</style>
<section class="gp-card gi" aria-label="Juego interactivo" data-interactive-game
    data-endpoint="{{ route('student.games.step', [$profile, $run]) }}" data-csrf="{{ csrf_token() }}"
    data-stage="{{ $profile->ageGroup() }}"
    @if ($garden) style="--gi-scene: url('{{ asset($garden) }}')" @endif>
    <script type="application/json" data-round-state>{!! json_encode($round, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) !!}</script>
    <button class="gp-btn gp-btn-secondary" type="button" data-game-pause aria-expanded="true" aria-controls="active-game-board">Pausar</button>
    <p data-game-paused hidden>Tu avance está guardado. Retoma el desafío cuando quieras.</p>
    <div data-game-board id="active-game-board">
        <h2>{{ $round['prompt'] }}</h2>
        <noscript><p>Activa JavaScript para usar los controles interactivos.</p></noscript>
    </div>
    <p role="status" aria-live="polite" data-game-status></p>
</section>
