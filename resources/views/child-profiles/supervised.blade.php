@php
    $stage    = $profile ? \App\Services\StudentExperience::STAGES[$profile->ageGroup()] : null;
    $display  = $profile?->student_display ?? 'default';
    $avatars  = \App\Services\StudentExperience::AVATARS;
    $ageGroup = $profile?->ageGroup() ?? 'preadolescente';
    $initialModal = match (true) {
        $supervised && $errors->has('password') => 'sp-exit-dialog',
        $errors->hasAny(['student_display_name', 'student_avatar', 'student_display']) => 'sp-profile-modal',
        $errors->hasAny(['reward', 'theme']) => 'sp-rewards-modal',
        default => session('student_modal'),
    };
    $worldAttention = \App\Services\LuminaAssets::path('world-attention', 'full');
    $worldMemory    = \App\Services\LuminaAssets::path('world-memory',    'full');
    $worldReading   = \App\Services\LuminaAssets::path('world-reading',   'full');
    $gameCoverPaths = [
        'attention-dogs'   => \App\Services\LuminaAssets::path('game-cover-attention',   'full'),
        'spot-differences' => \App\Services\LuminaAssets::path('game-cover-differences', 'full'),
        'memory-pairs'     => \App\Services\LuminaAssets::path('game-cover-memory',      'full'),
        'reading-story'    => \App\Services\LuminaAssets::path('game-cover-reading',     'full'),
        'word-search'      => \App\Services\LuminaAssets::path('game-cover-word-search', 'full'),
        'word-guess'       => \App\Services\LuminaAssets::path('game-cover-hangman',     'full'),
    ];
    $thumbFor = function(string $key): ?string {
        $path = \App\Services\LuminaAssets::path($key, 'thumb');
        if (!$path) $path = \App\Services\LuminaAssets::path($key, 'full');
        return $path ? asset($path) : null;
    };
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    @include('partials.color-mode')
    <meta name="viewport" content="width=device-width, initial-scale=1, interactive-widget=resizes-content">
    <title>{{ $stage[0] ?? 'Panel del estudiante' }} | Lúmina</title>
    @vite(['resources/css/auth-controls.css', 'resources/js/student-dialogs.js'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:opsz,wght@6..12,400;6..12,600;6..12,700;6..12,800&display=swap" rel="stylesheet">
    <style>
    /* ══════════════════════════════════════════════════
       TOKENS
    ══════════════════════════════════════════════════ */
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
        --white:        #ffffff;
        --border:       #D7DED4;
        --shadow-sm:    0 2px 8px rgba(23,37,34,.08);
        --shadow-md:    0 8px 28px rgba(23,37,34,.13);
        --radius:       1rem;
        --ease:         cubic-bezier(.25,.46,.45,.94);
        /* preadolescente defaults */
        --accent:       #176B5B;
        --accent-dark:  #105446;
        --accent-soft:  #e6f4ef;
        --hero-grad:    linear-gradient(135deg, #124f41 0%, #1e7060 40%, #3d9880 65%, #9fd4c5 100%);
        --hero-text:    #fff;
        --hero-muted:   rgba(255,255,255,.8);
        --hero-min-h:   260px;
        --card-radius:  1rem;
    }

    [data-stage="infantil"] {
        --accent:       #D99A45;
        --accent-dark:  #875617;
        --accent-soft:  #FFF3D9;
        --hero-grad:    linear-gradient(135deg, #c95f1a 0%, #e8893a 30%, #f5b942 60%, #ffe29a 100%);
        --hero-text:    #3d1f00;
        --hero-muted:   rgba(61,31,0,.6);
        --hero-min-h:   300px;
        --card-radius:  1.5rem;
    }

    [data-stage="adolescente"] {
        --accent:       #2a7a68;
        --accent-dark:  #1a5244;
        --accent-soft:  #d4e8e3;
        --hero-grad:    linear-gradient(135deg, #080f0d 0%, #111e1a 50%, #1c3028 100%);
        --hero-text:    #d8ede8;
        --hero-muted:   rgba(180,220,210,.65);
        --hero-min-h:   240px;
        --card-radius:  .75rem;
    }

    *, *::before, *::after { box-sizing: border-box; }

    body {
        margin: 0;
        font-family: 'Nunito Sans', 'Inter', system-ui, sans-serif;
        background: var(--cream);
        color: var(--ink);
        line-height: 1.6;
        min-height: 100vh;
    }

    [data-display="large"] { font-size: 1.08rem; }

    /* ══════════════════════════════════════════════════
       TOPBAR
    ══════════════════════════════════════════════════ */
    .sp-topbar {
        position: sticky; top: 0; z-index: 100;
        display: flex; align-items: center; gap: .9rem;
        padding: .65rem 1.25rem;
        background: var(--forest); color: #fff;
        box-shadow: 0 2px 12px rgba(0,0,0,.2);
    }
    .sp-brand {
        font-size: 1.08rem; font-weight: 800; color: var(--amber);
        letter-spacing: -.02em; text-decoration: none; flex-shrink: 0;
        display: inline-flex; align-items: center; gap: .4rem;
    }
    .sp-brand-logo { width: 24px; height: 24px; object-fit: contain; border-radius: 4px; }

    .sp-hamburger {
        display: flex; flex-direction: column; gap: 4px;
        background: none; border: none; cursor: pointer;
        padding: .35rem; border-radius: .4rem;
        color: rgba(255,255,255,.85); flex-shrink: 0;
    }
    .sp-hamburger span {
        display: block; width: 20px; height: 2px;
        background: currentColor; border-radius: 2px;
        transition: transform .2s, opacity .2s;
    }
    .sp-hamburger[aria-expanded="true"] span:nth-child(1) { transform: rotate(45deg) translate(4px, 4px); }
    .sp-hamburger[aria-expanded="true"] span:nth-child(2) { opacity: 0; }
    .sp-hamburger[aria-expanded="true"] span:nth-child(3) { transform: rotate(-45deg) translate(4px, -4px); }

    .sp-nav {
        display: none; position: absolute; top: 100%; left: 0; right: 0;
        background: var(--forest); padding: .5rem 1.25rem 1rem;
        flex-direction: column; gap: 0;
        border-top: 1px solid rgba(255,255,255,.1);
        z-index: 200; box-shadow: 0 8px 24px rgba(0,0,0,.2);
    }
    .sp-nav.is-open { display: flex; }
    .sp-nav a {
        color: rgba(255,255,255,.8); text-decoration: none;
        font-size: .92rem; font-weight: 500;
        padding: .6rem .75rem; border-radius: .4rem;
        transition: background .15s, color .15s;
        display: flex; align-items: center; gap: .4rem;
    }
    .sp-nav a:hover { background: rgba(255,255,255,.1); color: #fff; }
    .sp-nav-badge {
        background: var(--amber); color: var(--forest);
        font-size: .7rem; font-weight: 700;
        padding: .08rem .4rem; border-radius: 2rem; line-height: 1.4;
    }

    .sp-topbar-end { flex-shrink: 0; margin-left: auto; display: flex; align-items: center; gap: .65rem; }

    .sp-theme-btn {
        background: none; border: 1px solid rgba(255,255,255,.2);
        border-radius: 2rem; cursor: pointer; color: rgba(255,255,255,.75);
        font-family: inherit; font-size: .78rem; font-weight: 600;
        padding: .22rem .6rem; transition: all .15s; flex-shrink: 0;
    }
    .sp-theme-btn:hover { background: rgba(255,255,255,.12); color: #fff; }

    .sp-supervised-badge {
        font-size: .75rem; font-weight: 600;
        background: rgba(217,154,69,.18); color: var(--amber);
        border: 1px solid rgba(217,154,69,.35);
        padding: .2rem .6rem; border-radius: 2rem;
    }
    .sp-exit-link, .sp-back-link {
        font-size: .82rem; font-weight: 700; cursor: pointer;
        padding: .28rem .75rem; border-radius: 2rem;
        text-decoration: none; white-space: nowrap;
        line-height: 1.4; font-family: inherit; transition: all .15s;
    }
    .sp-exit-link {
        color: var(--amber); border: 1.5px solid rgba(217,154,69,.55);
        background: rgba(217,154,69,.12);
    }
    .sp-exit-link:hover { background: var(--amber); color: var(--forest); border-color: var(--amber); }
    .sp-back-link { color: rgba(255,255,255,.8); border: 1px solid rgba(255,255,255,.2); }
    .sp-back-link:hover { background: rgba(255,255,255,.12); color: #fff; }

    /* ══════════════════════════════════════════════════
       HERO — full-width illustrated
    ══════════════════════════════════════════════════ */
    .sp-hero {
        position: relative; overflow: hidden;
        min-height: var(--hero-min-h);
        background: var(--hero-grad);
        display: flex; align-items: center;
    }

    /* World image strips as background layers */
    .sp-hero-bg {
        position: absolute; inset: 0; display: flex;
        pointer-events: none; z-index: 0;
    }
    .sp-hero-layer {
        flex: 1; background-size: cover; background-position: center;
        opacity: .18;
        filter: saturate(.8);
    }
    /* Gradient overlay so text remains readable */
    .sp-hero::after {
        content: ''; position: absolute; inset: 0; z-index: 1;
        background: linear-gradient(90deg,
            rgba(0,0,0,.55) 0%,
            rgba(0,0,0,.3) 50%,
            rgba(0,0,0,.12) 100%);
        pointer-events: none;
    }
    [data-stage="infantil"] .sp-hero::after {
        background: linear-gradient(90deg,
            rgba(100,40,0,.4) 0%,
            rgba(100,40,0,.2) 50%,
            rgba(100,40,0,.05) 100%);
    }

    /* Infantil: decorative sparkles */
    [data-stage="infantil"] .sp-hero-deco {
        position: absolute; inset: 0; z-index: 1;
        pointer-events: none; overflow: hidden;
    }
    [data-stage="infantil"] .sp-hero-deco::before,
    [data-stage="infantil"] .sp-hero-deco::after {
        content: '✦ ★ ✦ ✶ ✦ ★';
        position: absolute; font-size: 1.1rem;
        color: rgba(255,230,100,.4); letter-spacing: .6rem;
        white-space: nowrap;
    }
    [data-stage="infantil"] .sp-hero-deco::before { top: .8rem; right: 2rem; }
    [data-stage="infantil"] .sp-hero-deco::after  { bottom: .8rem; left: 1rem; }

    /* Adolescente: subtle grid pattern */
    [data-stage="adolescente"] .sp-hero-deco {
        position: absolute; inset: 0; z-index: 1; pointer-events: none;
        background-image:
            linear-gradient(rgba(23,107,91,.08) 1px, transparent 1px),
            linear-gradient(90deg, rgba(23,107,91,.08) 1px, transparent 1px);
        background-size: 32px 32px;
    }

    .sp-hero-content {
        position: relative; z-index: 2;
        max-width: 1200px; margin: 0 auto; width: 100%;
        padding: 2rem 1.5rem;
        display: flex; align-items: center; gap: 2rem;
        flex-wrap: wrap;
    }

    /* ── Avatar ring ── */
    .sp-hero-avatar-ring {
        flex-shrink: 0; position: relative;
        width: 120px; height: 120px;
        border-radius: 50%;
        background: rgba(255,255,255,.18);
        border: 3px solid rgba(255,255,255,.5);
        box-shadow: 0 0 0 6px rgba(255,255,255,.1), var(--shadow-md);
        display: flex; align-items: center; justify-content: center;
        overflow: hidden;
    }
    [data-stage="infantil"] .sp-hero-avatar-ring {
        border-color: rgba(255,220,100,.7);
        box-shadow: 0 0 0 6px rgba(255,210,80,.2), 0 8px 32px rgba(0,0,0,.2);
    }
    [data-stage="adolescente"] .sp-hero-avatar-ring {
        border-color: rgba(100,200,170,.4);
        box-shadow: 0 0 0 4px rgba(100,200,170,.1), 0 8px 32px rgba(0,0,0,.35);
    }
    [data-student-frame="marco-dorado"] .sp-hero-avatar-ring {
        border-color: #d99a45;
        box-shadow: 0 0 0 6px rgba(217,154,69,.25), 0 8px 32px rgba(0,0,0,.2);
    }

    /* ── Hero text ── */
    .sp-hero-text { flex: 1; min-width: 0; }

    .sp-stage-pill {
        display: inline-block;
        font-size: .72rem; font-weight: 800; letter-spacing: .08em;
        text-transform: uppercase; color: var(--hero-text);
        background: rgba(255,255,255,.18);
        padding: .18rem .75rem; border-radius: 2rem;
        margin-bottom: .4rem; border: 1px solid rgba(255,255,255,.25);
    }

    .sp-hero-name {
        margin: 0 0 .2rem;
        font-size: 2rem; font-weight: 800; line-height: 1.1;
        color: var(--hero-text);
    }
    [data-stage="infantil"] .sp-hero-name { font-size: 2.4rem; }
    [data-stage="adolescente"] .sp-hero-name { font-size: 1.8rem; letter-spacing: -.02em; }

    .sp-hero-stage-desc {
        margin: 0 0 .9rem;
        font-size: .92rem; color: var(--hero-muted); line-height: 1.4;
    }

    .sp-hero-actions {
        display: flex; flex-wrap: wrap; gap: .5rem; align-items: center;
    }
    .sp-hero-btn {
        font-family: inherit; font-size: .82rem; font-weight: 700;
        padding: .4rem 1rem; border-radius: 2rem; cursor: pointer;
        border: none; transition: all .15s; display: inline-flex;
        align-items: center; gap: .3rem; white-space: nowrap;
    }
    .sp-hero-btn--edit {
        background: rgba(255,255,255,.18);
        color: var(--hero-text); border: 1.5px solid rgba(255,255,255,.4);
    }
    .sp-hero-btn--edit:hover { background: rgba(255,255,255,.32); }
    .sp-hero-btn--prefs {
        background: var(--amber); color: var(--forest);
    }
    .sp-hero-btn--prefs:hover { background: #c88830; }

    /* ── Mini stats (preadolescente / adolescente) ── */
    .sp-hero-stats-row {
        display: flex; flex-wrap: wrap; gap: .65rem; margin-top: .9rem;
    }
    .sp-hero-stat-pill {
        display: flex; flex-direction: column; align-items: center;
        background: rgba(255,255,255,.12);
        border: 1px solid rgba(255,255,255,.18);
        border-radius: .75rem; padding: .5rem .85rem;
        min-width: 60px;
    }
    .sp-hero-stat-pill strong {
        font-size: 1.3rem; font-weight: 800; line-height: 1;
        color: var(--hero-text);
    }
    .sp-hero-stat-pill span {
        font-size: .68rem; font-weight: 600; color: var(--hero-muted);
        text-transform: uppercase; letter-spacing: .05em;
    }
    .sp-hero-stat-pill--streak strong { color: #ffd97d; }

    /* XP bar */
    .sp-hero-xp {
        position: absolute; bottom: 0; left: 0; right: 0; z-index: 2;
        background: rgba(0,0,0,.35); padding: .3rem 1.5rem;
        display: flex; align-items: center; gap: .75rem;
    }
    .sp-xp-label {
        font-size: .68rem; font-weight: 800; letter-spacing: .07em;
        text-transform: uppercase; color: rgba(255,255,255,.65);
        white-space: nowrap; text-decoration: none;
    }
    .sp-xp-track {
        flex: 1; height: 6px; background: rgba(255,255,255,.18);
        border-radius: 4px; overflow: hidden;
    }
    .sp-xp-fill {
        height: 100%;
        background: linear-gradient(90deg, var(--amber), #ffd97d);
        border-radius: 4px; transition: width .6s var(--ease);
    }
    .sp-xp-count {
        font-size: .72rem; font-weight: 700;
        color: rgba(255,255,255,.8); white-space: nowrap;
    }

    /* ══════════════════════════════════════════════════
       STATS STRIP (infantil: big icons; older: compact)
    ══════════════════════════════════════════════════ */
    .sp-stats-strip {
        background: var(--white);
        border-bottom: 1px solid var(--border);
        padding: .75rem 1.25rem;
        display: flex; gap: .75rem; overflow-x: auto;
        scrollbar-width: none;
    }
    .sp-stats-strip::-webkit-scrollbar { display: none; }

    .sp-stat-card {
        display: flex; flex-direction: column; align-items: center;
        gap: .15rem; padding: .6rem 1.1rem; border-radius: var(--card-radius);
        background: var(--cream); border: 1.5px solid var(--border);
        min-width: 72px; flex-shrink: 0;
    }
    [data-stage="infantil"] .sp-stat-card { min-width: 80px; border-radius: 1.25rem; }
    .sp-stat-icon { font-size: 1.4rem; line-height: 1; }
    .sp-stat-value {
        font-size: 1.45rem; font-weight: 800; line-height: 1;
        color: var(--accent-dark);
    }
    .sp-stat-label {
        font-size: .66rem; font-weight: 700; text-transform: uppercase;
        letter-spacing: .05em; color: var(--muted);
    }
    .sp-stat-card--streak .sp-stat-value { color: var(--amber); }

    /* ══════════════════════════════════════════════════
       MAIN LAYOUT
    ══════════════════════════════════════════════════ */
    .sp-main {
        max-width: 1200px; margin: 0 auto;
        padding: 1.5rem 1.25rem 3rem;
        display: flex; flex-direction: column; gap: 1.5rem;
    }

    /* ══════════════════════════════════════════════════
       CONTINUE ADVENTURE CARD
    ══════════════════════════════════════════════════ */
    .sp-continue-card {
        display: grid; grid-template-columns: 180px 1fr;
        border-radius: var(--card-radius);
        overflow: hidden;
        box-shadow: var(--shadow-md);
        border: 1px solid var(--border);
        background: var(--white);
        animation: sp-enter .4s var(--ease) both;
    }
    @media (max-width: 540px) {
        .sp-continue-card { grid-template-columns: 1fr; }
        .sp-continue-art { height: 140px; }
    }
    .sp-continue-art {
        background: var(--accent-soft) center/cover no-repeat;
        display: flex; align-items: center; justify-content: center;
        position: relative; overflow: hidden; min-height: 150px;
    }
    .sp-continue-art::after {
        content: ''; position: absolute; inset: 0;
        background: linear-gradient(90deg, transparent 60%, rgba(255,255,255,.08) 100%);
    }
    .sp-continue-art-emoji { font-size: 3.5rem; opacity: .4; }

    .sp-continue-info {
        padding: 1.5rem; display: flex; flex-direction: column;
        justify-content: center; gap: .4rem;
    }
    .sp-continue-eyebrow {
        font-size: .72rem; font-weight: 800; letter-spacing: .08em;
        text-transform: uppercase; color: var(--accent);
    }
    .sp-continue-name {
        margin: 0; font-size: 1.3rem; font-weight: 800; color: var(--ink);
        line-height: 1.2;
    }
    .sp-continue-meta { margin: 0; font-size: .85rem; color: var(--muted); }

    /* ══════════════════════════════════════════════════
       SECTION WRAPPER
    ══════════════════════════════════════════════════ */
    .sp-section {
        background: var(--white);
        border-radius: var(--card-radius);
        box-shadow: var(--shadow-sm);
        border: 1px solid var(--border);
        padding: 1.4rem 1.5rem;
        animation: sp-enter .4s var(--ease) both;
    }

    .sp-section-header {
        display: flex; align-items: baseline; justify-content: space-between;
        margin-bottom: 1.1rem; gap: 1rem;
    }
    .sp-section-title {
        margin: 0; font-size: 1rem; font-weight: 800; color: var(--ink);
        text-transform: uppercase; letter-spacing: .05em;
    }
    [data-stage="adolescente"] .sp-section-title {
        font-size: .88rem; letter-spacing: .1em; color: var(--muted);
    }
    .sp-see-all {
        font-size: .82rem; font-weight: 600; color: var(--accent);
        text-decoration: none; white-space: nowrap;
        padding: .2rem .5rem; border-radius: .4rem;
        border: 1px solid transparent; transition: all .15s;
    }
    .sp-see-all:hover { border-color: var(--accent); background: var(--accent-soft); }

    /* ══════════════════════════════════════════════════
       ZONE MAP (infantil)
    ══════════════════════════════════════════════════ */
    .sp-zone-grid {
        display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem;
    }
    @media (max-width: 540px) { .sp-zone-grid { grid-template-columns: 1fr; } }

    .sp-zone {
        display: flex; flex-direction: column; border-radius: 1.25rem;
        text-decoration: none; overflow: hidden; border: 2px solid transparent;
        box-shadow: var(--shadow-sm);
        transition: transform .2s var(--ease), box-shadow .2s, border-color .2s;
    }
    .sp-zone:hover, .sp-zone:focus-visible {
        transform: translateY(-4px); box-shadow: var(--shadow-md);
        border-color: var(--accent); outline: none;
    }
    .sp-zone-art {
        height: 110px; background-size: cover; background-position: center;
        display: flex; align-items: flex-end; padding: .6rem .75rem;
        position: relative; overflow: hidden;
    }
    .sp-zone-art::after {
        content: ''; position: absolute; inset: 0;
        background: linear-gradient(to bottom, transparent 30%, rgba(23,37,34,.55) 100%);
        pointer-events: none;
    }
    .sp-zone--attention .sp-zone-art { background-color: #fff3c4; }
    .sp-zone--memory .sp-zone-art    { background-color: #c8f0e3; }
    .sp-zone--reading .sp-zone-art   { background-color: #d4e8ff; }
    .sp-zone-art-label {
        position: relative; z-index: 1; font-size: .82rem; font-weight: 800;
        color: #fff; text-shadow: 0 1px 4px rgba(0,0,0,.4);
    }
    .sp-zone-info {
        padding: .75rem 1rem .9rem; background: var(--white); flex: 1;
    }
    .sp-zone-info strong {
        display: block; font-size: .9rem; font-weight: 700; color: var(--ink); margin-bottom: .18rem;
    }
    .sp-zone-info span { font-size: .78rem; color: var(--muted); }

    /* ══════════════════════════════════════════════════
       GAMES GRID
    ══════════════════════════════════════════════════ */
    .sp-games-grid {
        display: grid; grid-template-columns: repeat(3, 1fr); gap: .9rem;
    }
    @media (max-width: 660px) { .sp-games-grid { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 380px) { .sp-games-grid { grid-template-columns: 1fr; } }

    .sp-game-card {
        display: flex; flex-direction: column;
        border-radius: var(--card-radius); overflow: hidden;
        border: 1.5px solid var(--border);
        text-decoration: none; background: var(--white);
        box-shadow: var(--shadow-sm);
        transition: transform .2s var(--ease), box-shadow .2s, border-color .2s;
    }
    .sp-game-card:hover, .sp-game-card:focus-visible {
        transform: translateY(-4px); box-shadow: var(--shadow-md);
        border-color: var(--accent); outline: none;
    }
    .sp-game-art {
        position: relative; height: 150px; overflow: hidden;
        background: var(--accent-soft);
        display: flex; align-items: center; justify-content: center;
    }
    [data-stage="infantil"] .sp-game-art { height: 130px; }
    [data-stage="adolescente"] .sp-game-art { height: 160px; }

    .sp-game-art img {
        width: 100%; height: 100%; object-fit: cover;
        display: block; transition: transform .3s var(--ease);
    }
    .sp-game-card:hover .sp-game-art img { transform: scale(1.06); }

    .sp-game-art-placeholder { font-size: 2.5rem; opacity: .3; }

    .sp-game-overlay {
        position: absolute; inset: 0; z-index: 1;
        background: rgba(23,37,34,.5);
        display: flex; align-items: center; justify-content: center;
        opacity: 0; transition: opacity .18s;
    }
    .sp-game-card:hover .sp-game-overlay,
    .sp-game-card:focus-visible .sp-game-overlay { opacity: 1; }
    [data-stage="adolescente"] .sp-game-overlay { background: rgba(8,15,13,.65); }

    .sp-game-play {
        font-size: .88rem; font-weight: 800; color: #fff;
        padding: .55rem 1.2rem; border-radius: 2rem;
        background: var(--accent); letter-spacing: .02em;
        box-shadow: 0 4px 16px rgba(0,0,0,.3);
    }
    [data-stage="infantil"] .sp-game-play { font-size: 1rem; padding: .6rem 1.4rem; }

    .sp-game-info {
        padding: .65rem .85rem .75rem; flex: 1;
        display: flex; align-items: center;
    }
    .sp-game-name {
        font-size: .85rem; font-weight: 700; color: var(--ink); line-height: 1.3;
    }
    [data-stage="adolescente"] .sp-game-name { font-size: .82rem; color: var(--muted); }

    /* Prácticas clásicas collapsible */
    .sp-classic {
        margin-top: 1rem; border: 1px solid var(--border);
        border-radius: .75rem; padding: .65rem .9rem;
    }
    .sp-classic summary {
        cursor: pointer; font-size: .85rem; color: var(--muted);
        font-weight: 500; list-style: none; user-select: none;
    }
    .sp-classic summary::-webkit-details-marker { display: none; }
    .sp-classic summary::before { content: '▸ '; }
    .sp-classic[open] summary::before { content: '▾ '; }
    .sp-classic-list {
        display: flex; flex-wrap: wrap; gap: .4rem; margin-top: .6rem;
    }
    .sp-classic-list a {
        font-size: .82rem; color: var(--pine); text-decoration: none;
        padding: .28rem .7rem; border-radius: 2rem;
        border: 1px solid var(--pine-light); background: var(--pine-light);
        transition: background .15s;
    }
    .sp-classic-list a:hover { background: #c3dfd7; }

    /* ══════════════════════════════════════════════════
       TASKS ROW
    ══════════════════════════════════════════════════ */
    .sp-tasks-row {
        display: flex; flex-wrap: wrap; gap: .75rem;
    }
    .sp-task-link {
        flex: 1; min-width: 200px;
        display: flex; align-items: center; justify-content: space-between;
        gap: .75rem; padding: 1rem 1.25rem;
        border-radius: var(--card-radius); border: 1.5px solid var(--border);
        background: var(--white); text-decoration: none; color: var(--ink);
        font-weight: 600; font-size: .9rem;
        box-shadow: var(--shadow-sm);
        transition: border-color .15s, background .15s, transform .15s;
    }
    .sp-task-link:hover { border-color: var(--accent); background: var(--accent-soft); transform: translateY(-2px); }
    .sp-task-link--pending {
        border-color: var(--amber); background: var(--amber-soft);
    }
    .sp-task-link--pending:hover { background: #fde8b2; }
    .sp-task-badge {
        background: var(--amber); color: var(--forest);
        font-size: .75rem; font-weight: 800; padding: .15rem .55rem;
        border-radius: 2rem; line-height: 1.4; white-space: nowrap;
        flex-shrink: 0;
    }
    .sp-task-icon { font-size: 1.3rem; flex-shrink: 0; }

    /* ══════════════════════════════════════════════════
       ACHIEVEMENTS
    ══════════════════════════════════════════════════ */
    .sp-achievements-row {
        display: flex; flex-wrap: wrap; gap: .4rem; margin-bottom: .9rem;
    }
    .sp-achievement-badge {
        display: inline-flex; align-items: center; gap: .3rem;
        background: linear-gradient(135deg, var(--accent) 0%, var(--accent-dark) 100%);
        color: #fff; font-size: .8rem; font-weight: 700;
        padding: .3rem .85rem; border-radius: 2rem;
    }
    .sp-achievements-empty { font-size: .88rem; color: var(--muted); font-style: italic; margin: 0; }

    /* Routine progress dots */
    .sp-routine-row {
        display: flex; align-items: center; gap: .75rem;
        font-size: .85rem; color: var(--muted); flex-wrap: wrap;
    }
    .sp-routine-dots { display: flex; gap: .3rem; }
    .sp-routine-dot {
        width: 10px; height: 10px; border-radius: 50%;
        background: var(--border); border: 1.5px solid var(--border);
    }
    .sp-routine-dot--done {
        background: var(--accent); border-color: var(--accent);
    }

    /* Adolescente stats table */
    .sp-progress-stats {
        display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
        gap: .6rem; margin-top: .4rem;
    }
    .sp-progress-stat {
        background: var(--cream); border-radius: .65rem;
        padding: .75rem 1rem; border: 1px solid var(--border);
    }
    .sp-progress-stat strong {
        display: block; font-size: 1.5rem; font-weight: 800;
        color: var(--accent-dark); line-height: 1; margin-bottom: .15rem;
    }
    .sp-progress-stat span { font-size: .72rem; color: var(--muted); text-transform: uppercase; letter-spacing: .05em; }

    /* ══════════════════════════════════════════════════
       LINKED PROFESSIONALS
    ══════════════════════════════════════════════════ */
    .sp-pro-link {
        display: inline-flex; align-items: center; gap: .4rem;
        font-size: .88rem; color: var(--pine); text-decoration: none;
        font-weight: 600; padding: .35rem .75rem;
        border: 1px solid var(--pine-light); background: var(--pine-light);
        border-radius: 2rem; transition: background .15s;
    }
    .sp-pro-link:hover { background: #c3dfd7; }

    /* ══════════════════════════════════════════════════
       ACCOUNT SECTION
    ══════════════════════════════════════════════════ */
    .sp-account-details { }
    .sp-account-details summary {
        list-style: none; cursor: pointer; display: inline-flex; align-items: center; gap: .4rem;
        font-size: .85rem; color: var(--muted); font-weight: 500; padding: .3rem 0; user-select: none;
    }
    .sp-account-details summary::-webkit-details-marker { display: none; }
    .sp-account-details summary::before { content: '▸ '; }
    .sp-account-details[open] summary::before { content: '▾ '; }
    .sp-account-links { display: flex; flex-direction: column; gap: .3rem; margin-top: .6rem; }
    .sp-account-links a {
        color: var(--pine); text-decoration: none; font-size: .9rem; font-weight: 500;
        padding: .4rem 0; border-bottom: 1px solid var(--border); transition: color .15s;
    }
    .sp-account-links a:last-child { border-bottom: none; }
    .sp-account-links a:hover { color: var(--pine-dark); }

    /* ══════════════════════════════════════════════════
       LEAVE SECTION
    ══════════════════════════════════════════════════ */
    .sp-leave-section { }
    .sp-field { margin-bottom: .9rem; }
    .sp-field label { display: block; font-size: .86rem; font-weight: 600; color: var(--ink); margin-bottom: .35rem; }
    .sp-field select, .sp-field input[type="password"], .sp-field input[type="text"] {
        width: 100%; padding: .6rem .85rem;
        border: 2px solid var(--border); border-radius: .6rem;
        background: var(--cream); font-family: inherit; font-size: .92rem;
        color: var(--ink); transition: border-color .15s; appearance: auto;
    }
    .sp-field select:focus, .sp-field input:focus { outline: none; border-color: var(--accent); }
    .sp-error { font-size: .82rem; color: #c0392b; margin: .25rem 0 0; }
    [role="status"] {
        font-size: .88rem; color: var(--pine-dark); background: var(--pine-light);
        padding: .45rem .75rem; border-radius: .5rem; margin-bottom: .9rem; display: block;
    }

    /* ══════════════════════════════════════════════════
       BUTTONS
    ══════════════════════════════════════════════════ */
    .sp-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: .4rem;
        padding: .7rem 1.5rem; border-radius: var(--card-radius);
        font-family: inherit; font-size: .92rem; font-weight: 700;
        cursor: pointer; border: 2px solid transparent;
        transition: all .15s var(--ease); text-decoration: none;
    }
    .sp-btn--primary {
        background: var(--accent); color: #fff;
    }
    .sp-btn--primary:hover { background: var(--accent-dark); }
    .sp-btn--secondary {
        background: var(--accent-soft); color: var(--accent-dark); border-color: var(--accent-soft);
    }
    .sp-btn--secondary:hover { background: var(--accent); color: #fff; }
    .sp-btn--leave { background: var(--forest); color: #fff; }
    .sp-btn--leave:hover { background: #0d1614; }
    .sp-btn:focus-visible { outline: 3px solid var(--amber); outline-offset: 2px; }

    /* ══════════════════════════════════════════════════
       MODALS (dialog)
    ══════════════════════════════════════════════════ */
    .sp-modal {
        padding: 0; border: none;
        border-radius: 1.25rem;
        box-shadow: 0 20px 60px rgba(23,37,34,.3), 0 0 0 1px rgba(23,37,34,.06);
        max-width: min(540px, calc(100vw - 2rem));
        width: 100%; background: var(--white);
        max-height: 90vh; flex-direction: column;
    }
    dialog[data-student-dialog]:not([open]) { display: none !important; }
    .sp-modal[open] { display: flex; }
    .sp-modal--wide { max-width: min(660px, calc(100vw - 2rem)); }
    .sp-modal::backdrop {
        background: rgba(23,37,34,.55);
        backdrop-filter: blur(6px); -webkit-backdrop-filter: blur(6px);
    }
    .sp-modal-header {
        display: flex; align-items: center; padding: 1.1rem 1.5rem;
        border-bottom: 1px solid var(--border); flex-shrink: 0; gap: 1rem;
    }
    .sp-modal-header h2 { margin: 0; font-size: 1.1rem; font-weight: 800; color: var(--ink); flex: 1; }
    .sp-modal-close {
        width: 2rem; height: 2rem; border-radius: 50%; background: var(--cream);
        border: none; cursor: pointer; font-size: 1.1rem; line-height: 1;
        display: flex; align-items: center; justify-content: center;
        color: var(--muted); transition: background .15s;
    }
    .sp-modal-close:hover { background: var(--border); color: var(--ink); }
    .sp-modal-body {
        overflow-y: auto; padding: 1.25rem 1.5rem 1.5rem; flex: 1;
    }

    /* Avatar picker grid inside modal */
    .sp-avatar-cards {
        display: grid; grid-template-columns: repeat(auto-fill, minmax(72px, 1fr));
        gap: .4rem; margin-block: .5rem;
    }
    .sp-avatar-card { position: relative; }
    .sp-avatar-card input[type="radio"] { position: absolute; opacity: 0; width: 0; height: 0; }
    .sp-avatar-card label {
        display: flex; flex-direction: column; align-items: center; gap: .28rem;
        padding: .45rem .35rem; border: 2px solid var(--border); border-radius: .75rem;
        background: #fafaf8; cursor: pointer;
        transition: border-color .15s, background .15s;
        font-size: .68rem; font-weight: 600; color: var(--muted); text-align: center;
    }
    .sp-avatar-card input:checked + label { border-color: var(--accent); background: var(--accent-soft); color: var(--accent-dark); }
    .sp-avatar-card label:hover { border-color: var(--accent); }
    .sp-avatar-card input:focus-visible + label { outline: 3px solid var(--amber); outline-offset: 2px; }

    /* ══════════════════════════════════════════════════
       EXIT DIALOG
    ══════════════════════════════════════════════════ */
    .sp-exit-dialog {
        padding: 0; border: none; border-radius: 1.25rem;
        box-shadow: 0 20px 60px rgba(23,37,34,.35);
        max-width: min(26rem, calc(100vw - 2rem)); width: 100%;
        background: #fff;
    }
    .sp-exit-dialog::backdrop {
        background: rgba(23,37,34,.6);
        backdrop-filter: blur(5px); -webkit-backdrop-filter: blur(5px);
    }
    .sp-exit-dialog-inner { padding: 1.75rem; }
    .sp-exit-dialog-head { display: flex; align-items: center; gap: .75rem; margin-bottom: 1rem; }
    .sp-exit-dialog-head h2 { margin: 0; font-size: 1.1rem; font-weight: 800; color: var(--ink); }
    .sp-exit-dialog-desc { color: var(--muted); font-size: .9rem; margin: 0 0 1.25rem; line-height: 1.6; }
    .sp-exit-dialog-actions { display: flex; gap: .6rem; flex-wrap: wrap; margin-top: 1rem; }
    .sp-exit-dialog-actions .sp-btn { flex: 1; justify-content: center; }

    /* ══════════════════════════════════════════════════
       EMPTY STATE
    ══════════════════════════════════════════════════ */
    .sp-empty {
        max-width: 540px; margin: 4rem auto; padding: 2rem;
        text-align: center; background: var(--white);
        border-radius: var(--radius); box-shadow: var(--shadow-sm);
    }

    /* ══════════════════════════════════════════════════
       PAGINATION
    ══════════════════════════════════════════════════ */
    nav[aria-label="Paginación"] { margin-top: .75rem; }

    /* ══════════════════════════════════════════════════
       ANIMATIONS
    ══════════════════════════════════════════════════ */
    @keyframes sp-enter {
        from { opacity: 0; transform: translateY(14px); }
        to   { opacity: 1; transform: translateY(0); }
    }
    .sp-section:nth-child(1) { animation-delay: .05s; }
    .sp-section:nth-child(2) { animation-delay: .1s; }
    .sp-section:nth-child(3) { animation-delay: .15s; }
    .sp-section:nth-child(n+4) { animation-delay: .2s; }

    /* ══════════════════════════════════════════════════
       RESPONSIVE
    ══════════════════════════════════════════════════ */
    @media (max-width: 480px) {
        .sp-topbar { gap: .5rem; padding-inline: .75rem; }
        .sp-topbar-end { gap: .4rem; min-width: 0; flex-shrink: 1; }
        .sp-supervised-badge { line-height: 1.2; }
        .sp-exit-link, .sp-back-link { flex-shrink: 0; }
        .sp-hero-name { font-size: 1.6rem; }
        [data-stage="infantil"] .sp-hero-name { font-size: 2rem; }
        .sp-hero-avatar-ring { width: 90px; height: 90px; }
        .sp-hero-content { gap: 1.1rem; }
    }

    /* ══════════════════════════════════════════════════
       REFINEMENTS V6.5
    ══════════════════════════════════════════════════ */

    /* Hero — avatar glow pulse */
    @keyframes sp-avatar-glow {
        0%, 100% { box-shadow: 0 0 0 6px rgba(255,255,255,.1), 0 8px 32px rgba(0,0,0,.2); }
        50%       { box-shadow: 0 0 0 14px rgba(255,255,255,.18), 0 12px 48px rgba(0,0,0,.28); }
    }
    .sp-hero-avatar-ring { animation: sp-avatar-glow 3s ease-in-out infinite; }

    /* Hero layers slightly more visible */
    .sp-hero-layer { opacity: .22; filter: saturate(.85) brightness(1.05); }

    /* Hero text shadow */
    .sp-hero-name { text-shadow: 0 2px 16px rgba(0,0,0,.18); }

    /* Stage pill */
    .sp-stage-pill { background: rgba(255,255,255,.22); border: 1px solid rgba(255,255,255,.4); padding: .22rem .9rem; }

    /* Hero actions */
    .sp-hero-btn--edit {
        background: rgba(255,255,255,.18);
        backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px);
    }
    .sp-hero-btn--prefs { box-shadow: 0 2px 8px rgba(217,154,69,.35); }

    /* Hero stat pills — glass effect */
    .sp-hero-stat-pill { backdrop-filter: blur(4px); -webkit-backdrop-filter: blur(4px); }

    /* XP bar thicker + shimmer */
    .sp-xp-track { height: 7px; }
    @keyframes sp-shimmer {
        0% { background-position: 200% 0; }
        100% { background-position: -200% 0; }
    }
    .sp-xp-fill {
        background: linear-gradient(90deg, #c88828 0%, var(--amber) 35%, #ffd97d 50%, var(--amber) 65%, #c88828 100%);
        background-size: 200% auto;
        animation: sp-shimmer 3s linear infinite;
    }

    /* Stats strip — interactive */
    .sp-stat-card {
        box-shadow: 0 2px 8px rgba(23,37,34,.06);
        transition: transform .15s var(--ease), box-shadow .15s;
        cursor: default;
    }
    .sp-stat-card:hover { transform: translateY(-3px); box-shadow: 0 6px 20px rgba(23,37,34,.12); }

    /* Continue card */
    .sp-continue-card { box-shadow: 0 12px 36px rgba(23,37,34,.14), 0 0 0 1px rgba(23,37,34,.04); }
    .sp-continue-eyebrow { color: var(--amber); font-size: .8rem; }

    /* Section cards — accent top border */
    .sp-section { border-top: 3px solid var(--accent); }
    [data-stage="infantil"] .sp-section { border-top-color: var(--amber); }

    /* Game cards */
    .sp-game-card { box-shadow: 0 4px 12px rgba(23,37,34,.08), 0 0 0 1px rgba(23,37,34,.03); }
    .sp-game-card:hover, .sp-game-card:focus-visible {
        transform: translateY(-5px) scale(1.01);
        box-shadow: 0 12px 32px rgba(23,37,34,.16);
    }
    .sp-game-info {
        padding: .7rem 1rem .8rem;
        background: linear-gradient(to right, var(--accent-soft) 0%, #fff 100%);
    }
    [data-stage="adolescente"] .sp-game-info { background: #f7f6f0; }

    /* Task links — left accent strip */
    .sp-task-link { border-left: 3px solid transparent; }
    .sp-task-link--pending { border-left-color: var(--amber); }
    .sp-task-link:hover { border-left-color: var(--accent); }

    /* Achievement badges */
    .sp-achievement-badge { font-size: .82rem; padding: .32rem .9rem; box-shadow: 0 2px 8px rgba(23,107,91,.2); }

    /* Progress stats */
    .sp-progress-stat {
        transition: transform .15s var(--ease);
        box-shadow: 0 2px 8px rgba(23,37,34,.06);
    }
    .sp-progress-stat:hover { transform: translateY(-2px); }
    .sp-progress-stat strong { font-size: 1.75rem; }

    /* Modals */
    .sp-modal { box-shadow: 0 24px 72px rgba(23,37,34,.35), 0 0 0 1px rgba(23,37,34,.06); }
    .sp-modal-body { scrollbar-width: thin; scrollbar-color: var(--border) transparent; }
    .sp-modal-close {
        width: 2.1rem; height: 2.1rem; font-size: 1.15rem;
        border: 1px solid var(--border); color: var(--ink);
    }
    .sp-modal-close:hover { background: var(--ink); color: #fff; border-color: var(--ink); }

    /* Rewards modal — better stats bar */
    #sp-rewards-modal .sr-stats {
        display: flex; gap: .6rem; margin-bottom: 1.25rem;
        padding: .8rem 1rem; background: var(--accent-soft);
        border-radius: 1rem; border: 1px solid rgba(23,107,91,.12);
    }
    #sp-rewards-modal .sr-stat {
        flex: 1; text-align: center; padding: .5rem .4rem;
        background: rgba(255,255,255,.65); border-radius: .75rem; min-width: 0;
    }
    #sp-rewards-modal .sr-stat-value {
        font-size: 1.5rem; font-weight: 800; display: block;
        color: var(--accent-dark); line-height: 1; margin-bottom: .15rem;
    }
    #sp-rewards-modal .sr-stat-label {
        font-size: .62rem; color: var(--muted); text-transform: uppercase;
        letter-spacing: .04em; display: block;
    }
    #sp-rewards-modal .sr-stat--streak .sr-stat-value { color: var(--amber); }

    /* Reward option cards */
    #sp-rewards-modal .sr-reward-option {
        border-radius: 1rem !important;
        transition: transform .15s, box-shadow .15s, border-color .15s !important;
        box-shadow: 0 1px 4px rgba(23,37,34,.06) !important;
    }
    #sp-rewards-modal .sr-reward-option--equipped {
        box-shadow: 0 0 0 2px var(--accent), 0 4px 16px rgba(23,107,91,.18) !important;
    }
    #sp-rewards-modal label:hover .sr-reward-option {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(23,37,34,.12) !important;
    }

    /* Avatar picker */
    .sp-avatar-card label {
        transition: border-color .15s, transform .15s, box-shadow .15s;
    }
    .sp-avatar-card label:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(23,37,34,.1); }
    .sp-avatar-card input:checked + label {
        box-shadow: 0 0 0 2px var(--accent), 0 4px 12px rgba(23,107,91,.15);
    }

    /* ══════════════════════════════════════════════════
       REDUCED MOTION
    ══════════════════════════════════════════════════ */
    @media (prefers-reduced-motion: reduce) {
        *, .sp-section, .sp-continue-card { transition: none !important; animation: none !important; }
        .sp-xp-fill { transition: none !important; }
        .sp-hero-avatar-ring { animation: none !important; }
    }
    </style>
</head>
<body data-student-panel data-initial-dialog="{{ $initialModal }}" data-stage="{{ $ageGroup }}" data-display="{{ $display }}"
      data-student-palette="{{ $rewards['equipped']['palette'] ?? '' }}"
      data-student-frame="{{ $rewards['equipped']['frame'] ?? '' }}">
<style>
    /* ── DARK MODE ── */
    [data-color-mode="dark"] body {
        color-scheme: dark;
        --cream: #172522; --white: #1d3330; --ink: #f7f6f0; --muted: #c0cfc6; --border: #3d5c50;
        --history-complete-bg: #304941; --history-complete-ink: #b6e7d6; --history-pending-bg: #243a33;
    }
    [data-color-mode="dark"] .sp-section,
    [data-color-mode="dark"] .sp-continue-card,
    [data-color-mode="dark"] .sp-task-link {
        background: #243a33; border-color: #3d5c50; color: #f7f6f0;
    }
    [data-color-mode="dark"] .sp-game-card {
        background: #243a33; border-color: #3d5c50;
    }
    [data-color-mode="dark"] .sp-stats-strip {
        background: #1d3330; border-color: #3d5c50;
    }
    [data-color-mode="dark"] .sp-stat-card {
        background: #172522; border-color: #3d5c50;
    }
    [data-color-mode="dark"] .sp-game-name { color: #d0e8df; }
    [data-color-mode="dark"] a.sp-see-all { color: #9bd7c2; }
    [data-color-mode="dark"] a.sp-see-all:hover {
        background: #304941; border-color: #7ecbab;
    }
    [data-color-mode="dark"] .sp-continue-name { color: #f7f6f0; }
    [data-color-mode="dark"] .sp-zone-info { background: #243a33; }
    [data-color-mode="dark"] .sp-modal { background: #1d3330; }
    [data-color-mode="dark"] .sp-modal-header { border-color: #3d5c50; }
    [data-color-mode="dark"] .sp-modal-header h2 { color: #f7f6f0; }
    [data-color-mode="dark"] .sp-modal-close { background: #243a33; color: #c0cfc6; }
    [data-color-mode="dark"] .sp-exit-dialog { background: #1d3330; color: #f7f6f0; }
    [data-color-mode="dark"] .sp-exit-dialog-head h2 { color: #f7f6f0; }
    [data-color-mode="dark"] .sp-field select,
    [data-color-mode="dark"] .sp-field input { background: #1d3330; color: #f7f6f0; border-color: #3d5c50; }
    [data-color-mode="dark"] .sp-avatar-card label { background: #1d3330; border-color: #3d5c50; color: #c0cfc6; }
    [data-color-mode="dark"] .sp-classic { border-color: #3d5c50; }
    [data-color-mode="dark"] .sp-classic-list a { background: rgba(23,107,91,.2); border-color: rgba(23,107,91,.4); color: #7ecbab; }
    [data-color-mode="dark"] .sp-account-links a { color: #7ecbab; border-color: #3d5c50; }
    [data-color-mode="dark"] .sp-progress-stat { background: #172522; border-color: #3d5c50; }
    [data-color-mode="dark"] .sp-routine-dot { background: #3d5c50; border-color: #3d5c50; }
    [data-color-mode="dark"] .sp-hero-xp { background: rgba(0,0,0,.55); }
    /* Rewards partial dark */
    [data-color-mode="dark"] .sr-stat { background: #172522; }

    /* Palette overrides */
    [data-student-palette="bosque"] .sp-main { background: #dcefe4; border-radius: 1rem; }
    [data-student-palette="cielo"]  .sp-main { background: #def0ff; border-radius: 1rem; }
    [data-color-mode="dark"] [data-student-palette="bosque"] .sp-main { background: #203830; }
    [data-color-mode="dark"] [data-student-palette="cielo"] .sp-main { background: #23364a; }
    [data-student-frame="marco-dorado"] .sp-hero-avatar-ring {
        border-color: #d99a45; box-shadow: 0 0 0 6px rgba(217,154,69,.25), 0 8px 32px rgba(0,0,0,.2);
    }

    /* V6.5 dark mode additions */
    [data-color-mode="dark"] .sp-section { border-top-color: rgba(23,107,91,.55); }
    [data-color-mode="dark"] [data-stage="infantil"] .sp-section { border-top-color: rgba(217,154,69,.55); }
    [data-color-mode="dark"] .sp-game-info { background: #1d3330; }
    [data-color-mode="dark"] [data-stage="adolescente"] .sp-game-info { background: #1d3330; }
    [data-color-mode="dark"] .sp-modal-close:hover { background: #f7f6f0; color: #172522; border-color: #f7f6f0; }
    [data-color-mode="dark"] #sp-rewards-modal .sr-stat { background: rgba(255,255,255,.08); }
    [data-color-mode="dark"] #sp-rewards-modal .sr-stats { background: rgba(23,107,91,.2); border-color: rgba(23,107,91,.2); }
    [data-color-mode="dark"] #sp-rewards-modal .sr-stat-value { color: #9bd7c2; }

    /* ═══ V7.0 · Fondo personal del estudiante ═══ */
    .sp-bg-panel { padding: 0; overflow: hidden; }
    .sp-bg-panel > summary {
        display: flex; align-items: center; gap: .85rem; min-height: 64px; padding: .85rem 1.2rem;
        list-style: none; cursor: pointer; color: var(--ink);
    }
    .sp-bg-panel > summary::-webkit-details-marker { display: none; }
    .sp-bg-panel > summary:hover { background: color-mix(in srgb, var(--accent) 7%, transparent); }
    .sp-bg-panel > summary:focus-visible { outline: 3px solid var(--accent); outline-offset: -3px; }
    .sp-bg-dot {
        width: 38px; height: 38px; flex-shrink: 0; border-radius: 50%;
        background: conic-gradient(#f2accc 0 16.6%, #a8b8ee 0 33.3%, #a7d8bd 0 50%, #c7b1ec 0 66.6%, #a8ddeb 0 83.3%, #f3c19e 0);
        box-shadow: inset 0 0 0 5px rgba(255,255,255,.75), 0 2px 8px rgba(23,37,34,.15);
    }
    .sp-bg-dot[style] { background: radial-gradient(circle at 50% 40%, #fff 0 22%, var(--swatch) 70%); }
    .sp-bg-text { display: grid; gap: .1rem; min-width: 0; }
    .sp-bg-text strong { font-size: 1rem; font-weight: 800; }
    .sp-bg-text span { color: var(--muted); font-size: .82rem; }
    .sp-bg-chevron { margin-inline-start: auto; color: var(--muted); transition: transform .2s var(--ease); flex-shrink: 0; }
    .sp-bg-panel[open] .sp-bg-chevron { transform: rotate(180deg); }
    .sp-bg-panel[open] > summary { border-bottom: 1px solid var(--border); }
    .sp-bg-form { display: grid; gap: .9rem; padding: 1rem 1.2rem 1.2rem; }
    .sp-bg-form .bg-picker { padding: 0; border: 0; background: transparent; }
    .sp-bg-form .bg-picker legend { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
    .sp-bg-form > .sp-btn { justify-self: start; background: var(--accent-dark); color: #fff; min-height: 46px; }
    .sp-bg-form > .sp-btn:hover { filter: brightness(1.12); }
    .sp-bg-status, .sp-bg-error { margin: .9rem 1.2rem 0; padding: .6rem .85rem; border-radius: .7rem; font-weight: 700; font-size: .9rem; }
    .sp-bg-status { background: #e9f8f0; color: #146c43; }
    .sp-bg-error { background: #fff1f0; color: #b42318; }
    [data-color-mode="dark"] .sp-bg-status { background: #1a3028; color: #7ecbab; }
    [data-color-mode="dark"] .sp-bg-error { background: #3a1d1a; color: #ffb7ae; }
    @media (prefers-reduced-motion: reduce) { .sp-bg-chevron { transition: none; } }
</style>

@php $luminaLogo = \App\Services\LuminaAssets::path('lumina-logo', 'full'); @endphp

{{-- ═══ TOPBAR ═══ --}}
@if ($profile)
    @include('partials.dashboard-background', ['backgroundOwner' => $profile])
@endif

<header class="sp-topbar">
    <span class="sp-brand">
        @if($luminaLogo)<img class="sp-brand-logo" src="{{ asset($luminaLogo) }}" alt="" aria-hidden="true">@endif
        Lúmina
    </span>

    @if ($profile)
    <button class="sp-hamburger" aria-expanded="false" aria-controls="sp-nav" aria-label="Abrir menú">
        <span></span><span></span><span></span>
    </button>
    <nav id="sp-nav" class="sp-nav" aria-label="Navegación del estudiante">
        @if (\App\Models\EducationalGameAttempt::available())
            <a href="{{ route('student.games.index', $profile) }}">🗺 Juegos</a>
        @endif
        @if ($activitiesAvailable)
            <a href="{{ route('activity-assignments.index', $profile) }}">
                📋 Tareas
                @if ($pendingActivities > 0)<span class="sp-nav-badge">{{ $pendingActivities }}</span>@endif
            </a>
        @endif
        @if ($questionnairesAvailable)
            <a href="{{ route('assigned-questionnaires.index', $profile) }}">
                📝 Cuestionarios
                @if ($pendingQuestionnaires > 0)<span class="sp-nav-badge">{{ $pendingQuestionnaires }}</span>@endif
            </a>
        @endif
        <a href="{{ route('child-profiles.progress', $profile) }}">📊 Mi progreso</a>
    </nav>
    @endif

    <div class="sp-topbar-end">
        <button type="button" class="sp-theme-btn" id="sp-theme-toggle" aria-label="Cambiar tema">☀</button>
        @if ($supervised)
            <span class="sp-supervised-badge">Modo supervisado</span>
            <button type="button" class="sp-exit-link" data-exit-modal data-open-modal="sp-exit-dialog" aria-haspopup="dialog">Salir →</button>
        @elseif ($profile)
            <a href="{{ route('dashboard') }}" class="sp-back-link">← Volver</a>
        @endif
    </div>
</header>

@if ($profile)

{{-- ═══ HERO — full-width illustrated ═══ --}}
<section class="sp-hero" aria-label="Bienvenida">
    {{-- Background world image layers --}}
    <div class="sp-hero-bg" aria-hidden="true">
        @if ($worldAttention)
            <div class="sp-hero-layer" style="background-image:url('{{ asset($worldAttention) }}')"></div>
        @endif
        @if ($worldMemory)
            <div class="sp-hero-layer" style="background-image:url('{{ asset($worldMemory) }}')"></div>
        @endif
        @if ($worldReading)
            <div class="sp-hero-layer" style="background-image:url('{{ asset($worldReading) }}')"></div>
        @endif
    </div>
    {{-- Stage decoration --}}
    <div class="sp-hero-deco" aria-hidden="true"></div>

    {{-- Content --}}
    <div class="sp-hero-content">
        {{-- Avatar --}}
        <div class="sp-hero-avatar-ring" aria-hidden="true">
            <x-student-avatar
                :type="($rewards['equipped']['avatar'] ?? null) === 'ilustracion-lunar' ? 'lunar' : ($profile->student_avatar ?? 'fox')"
                size="110" />
        </div>

        {{-- Text --}}
        <div class="sp-hero-text">
            <span class="sp-stage-pill">{{ $stage[0] ?? 'Exploradores' }}</span>
            <h1 class="sp-hero-name">Hola, {{ $rewards['display_name'] ?? $profile->name }}</h1>
            <p class="sp-hero-stage-desc">{{ $stage[1] ?? '' }}</p>
            <div class="sp-hero-actions">
                @if ($preferencesAvailable)
                    <button class="sp-hero-btn sp-hero-btn--edit" type="button"
                            data-open-modal="sp-profile-modal" aria-haspopup="dialog">
                        ✎ Editar perfil
                    </button>
                @endif
                @if ($rewards)
                    <button class="sp-hero-btn sp-hero-btn--prefs" type="button"
                            data-open-modal="sp-rewards-modal" aria-haspopup="dialog">
                        🎨 Personalizar
                    </button>
                @endif
            </div>

            {{-- Stats pills (preadolescente / adolescente) --}}
            @if ($ageGroup !== 'infantil' && $rewards)
            <div class="sp-hero-stats-row" role="list" aria-label="Resumen">
                <div class="sp-hero-stat-pill sp-hero-stat-pill--balance" role="listitem">
                    <strong>{{ $rewards['balance'] }} puntos</strong>
                    <span>disponibles</span>
                </div>
                <div class="sp-hero-stat-pill" role="listitem">
                    <strong>{{ $rewards['earned'] }}</strong>
                    <span>puntos ganados</span>
                </div>
                <div class="sp-hero-stat-pill sp-hero-stat-pill--streak" role="listitem">
                    <strong>🔥 {{ $rewards['streak'] }}</strong>
                    <span>{{ (int) $rewards['streak'] === 1 ? 'día de racha' : 'días de racha' }}</span>
                </div>
                <div class="sp-hero-stat-pill" role="listitem">
                    <strong>{{ (int) $completed->total }}</strong>
                    <span>completadas</span>
                </div>
                @if (count($achievements) > 0)
                <div class="sp-hero-stat-pill" role="listitem">
                    <strong>{{ count($achievements) }}</strong>
                    <span>logros</span>
                </div>
                @endif
            </div>
            @endif

            {{-- Linked professionals (supervised) --}}
            @if ($supervised && count($linkedProfessionals) > 0)
            <div style="margin-top:.7rem;display:flex;flex-wrap:wrap;gap:.4rem">
                @foreach ($linkedProfessionals as $linkedProfessional)
                    <a class="sp-pro-link" href="{{ route('child-profiles.professionals.presentation', [$profile, $linkedProfessional]) }}">
                        👩‍⚕️ {{ $linkedProfessional->user->name }}
                    </a>
                @endforeach
            </div>
            @endif
        </div>
    </div>

    {{-- XP / progress bar (preadolescente / adolescente) --}}
    @if ($ageGroup !== 'infantil' && $rewards && $rewards['next_cost'])
    @php $rewardProgress = min($rewards['next_cost'], $rewards['balance']); @endphp
    <div class="sp-hero-xp">
        <span class="sp-xp-label">Siguiente canje</span>
        <div class="sp-xp-track" role="progressbar"
             aria-label="Saldo para el próximo canje"
             aria-valuemin="0" aria-valuemax="{{ $rewards['next_cost'] }}"
             aria-valuenow="{{ $rewardProgress }}">
            <div class="sp-xp-fill" style="width:{{ 100 * $rewardProgress / $rewards['next_cost'] }}%"></div>
        </div>
        <span class="sp-xp-count">{{ $rewards['balance'] }}/{{ $rewards['next_cost'] }} pts</span>
    </div>
    @endif
</section>

{{-- ═══ STATS STRIP (infantil) ═══ --}}
@if ($ageGroup === 'infantil' && $rewards)
<div class="sp-stats-strip" role="list" aria-label="Mis puntos">
    <div class="sp-stat-card" role="listitem">
        <span class="sp-stat-icon" aria-hidden="true">⭐</span>
        <span class="sp-stat-value">{{ $rewards['balance'] }}</span>
        <span class="sp-stat-label">Puntos disponibles</span>
    </div>
    <div class="sp-stat-card sp-stat-card--earned" role="listitem">
        <span class="sp-stat-icon" aria-hidden="true">🏅</span>
        <span class="sp-stat-value">{{ $rewards['earned'] }}</span>
        <span class="sp-stat-label">Puntos ganados</span>
    </div>
    <div class="sp-stat-card" role="listitem">
        <span class="sp-stat-icon" aria-hidden="true">🏆</span>
        <span class="sp-stat-value">{{ count($achievements) }}</span>
        <span class="sp-stat-label">Logros</span>
    </div>
    <div class="sp-stat-card" role="listitem">
        <span class="sp-stat-icon" aria-hidden="true">✅</span>
        <span class="sp-stat-value">{{ (int) $completed->total }}</span>
        <span class="sp-stat-label">Completadas</span>
    </div>
    <div class="sp-stat-card sp-stat-card--streak" role="listitem">
        <span class="sp-stat-icon" aria-hidden="true">🔥</span>
        <span class="sp-stat-value">{{ $rewards['streak'] }}</span>
        <span class="sp-stat-label">{{ (int) $rewards['streak'] === 1 ? 'Día seguido' : 'Días seguidos' }}</span>
    </div>
</div>
@endif

{{-- ═══ MAIN ═══ --}}
<main class="sp-main">
@if (\App\Services\DashboardPreferences::available($profile))
    @php
        $spBackground = \App\Services\DashboardPreferences::read($profile);
        $spBackgroundColor = \App\Services\DashboardPreferences::COLORS[$spBackground['background'] ?? ''] ?? null;
    @endphp
    <details class="sp-section sp-bg-panel" @if ($errors->hasAny(['background', 'intensity']) || session('background_saved')) open @endif>
        <summary>
            <span class="sp-bg-dot" aria-hidden="true" @if ($spBackgroundColor) style="--swatch: {{ $spBackgroundColor[1] }}" @endif></span>
            <span class="sp-bg-text">
                <strong>Colores de fondo gratis</strong>
                <span>{{ $spBackgroundColor ? 'Fondo '.\Illuminate\Support\Str::lower($spBackgroundColor[0]) : 'Fondo predeterminado' }} · también se usa en tus juegos</span>
            </span>
            <svg class="sp-bg-chevron" width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m6 9 6 6 6-6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </summary>
        @if (session('background_saved'))<p class="sp-bg-status" role="status">Fondo guardado.</p>@endif
        @error('background')<p class="sp-bg-error" role="alert">{{ $message }}</p>@enderror
        @error('intensity')<p class="sp-bg-error" role="alert">{{ $message }}</p>@enderror
        <form class="sp-bg-form" method="POST" action="{{ $supervised ? route('student.background') : route('student.own.background', $profile) }}">
            @csrf @method('PUT')
            @include('partials.background-fields', ['preferences' => $spBackground])
            <button type="submit" class="sp-btn sp-btn--primary">Guardar fondo</button>
        </form>
    </details>
@endif


    {{-- CONTINUE ADVENTURE --}}
    @if ($openAdventure || $lastAdventure)
    @php
        $adventure  = $openAdventure?->game ?? $lastAdventure->activity_code;
        $advCover   = isset($gameCoverPaths[$adventure]) && $gameCoverPaths[$adventure]
                        ? asset($gameCoverPaths[$adventure]) : null;
    @endphp
    <section class="sp-continue-card" aria-label="Continuar aventura">
        <div class="sp-continue-art" @if($advCover) style="background-image:url('{{ $advCover }}')" @endif>
            @if (!$advCover)
                <span class="sp-continue-art-emoji" aria-hidden="true">🗺</span>
            @endif
        </div>
        <div class="sp-continue-info">
            <span class="sp-continue-eyebrow">{{ $openAdventure ? '▶ Partida en curso' : 'Última actividad' }}</span>
            <h2 class="sp-continue-name">{{ $catalog[$adventure]['name'] ?? $adventure }}</h2>
            <p class="sp-continue-meta">
                {{ ($openAdventure ?? $lastAdventure)->created_at?->diffForHumans() }}
                {{ $openAdventure ? ' · Nivel '.$openAdventure->level : ($lastAdventure->completed ? ' · Completada' : ' · Intento') }}
            </p>
            <a href="{{ $openAdventure ? route('student.games.show', [$profile, $openAdventure]) : route('student.games.index', $profile).'#'.$adventure }}"
               class="sp-btn sp-btn--primary" style="margin-top:.6rem;width:fit-content">
                {{ $openAdventure ? '▶ Retomar partida' : '▶ Seguir jugando' }}
            </a>
        </div>
    </section>
    @endif

    {{-- ZONE MAP (infantil) --}}
    @if ($ageGroup === 'infantil' && \App\Models\EducationalGameAttempt::available())
    <section class="sp-section">
        <div class="sp-section-header">
            <h2 class="sp-section-title">Elige tu mundo</h2>
            <a href="{{ route('student.games.index', $profile) }}" class="sp-see-all">Ver todos →</a>
        </div>
        <div class="sp-zone-grid">
            <a href="{{ route('student.games.index', $profile) }}{{ isset($catalog['attention-dogs']) ? '#attention-dogs' : (isset($catalog['spot-differences']) ? '#spot-differences' : '') }}"
               class="sp-zone sp-zone--attention">
                <div class="sp-zone-art" @if($worldAttention) style="background-image:url('{{ asset($worldAttention) }}')" @endif>
                    <span class="sp-zone-art-label">🌸 Jardín de la Atención</span>
                </div>
                <div class="sp-zone-info">
                    <strong>Jardín de la Atención</strong>
                    <span>Busca, compara y descubre</span>
                </div>
            </a>
            <a href="{{ route('student.games.index', $profile) }}{{ isset($catalog['memory-pairs']) ? '#memory-pairs' : '' }}"
               class="sp-zone sp-zone--memory">
                <div class="sp-zone-art" @if($worldMemory) style="background-image:url('{{ asset($worldMemory) }}')" @endif>
                    <span class="sp-zone-art-label">🗼 Torre de los Recuerdos</span>
                </div>
                <div class="sp-zone-info">
                    <strong>Torre de los Recuerdos</strong>
                    <span>Empareja y memoriza</span>
                </div>
            </a>
            <a href="{{ route('student.games.index', $profile) }}{{ isset($catalog['reading-story']) ? '#reading-story' : (isset($catalog['word-search']) ? '#word-search' : '') }}"
               class="sp-zone sp-zone--reading">
                <div class="sp-zone-art" @if($worldReading) style="background-image:url('{{ asset($worldReading) }}')" @endif>
                    <span class="sp-zone-art-label">🌳 Bosque de las Palabras</span>
                </div>
                <div class="sp-zone-info">
                    <strong>Bosque de las Palabras</strong>
                    <span>Lee, descubre y aprende</span>
                </div>
            </a>
        </div>
    </section>
    @endif

    {{-- GAMES SECTION --}}
    <section class="sp-section">
        <div class="sp-section-header">
            <h2 class="sp-section-title">
                @if ($ageGroup === 'infantil') Todas las actividades
                @elseif ($ageGroup === 'adolescente') Áreas de práctica
                @else Misiones y actividades
                @endif
            </h2>
            @if (\App\Models\EducationalGameAttempt::available())
                <a href="{{ route('student.games.index', $profile) }}" class="sp-see-all">Ver por niveles →</a>
            @endif
        </div>

        <div class="sp-games-grid">
            @if (\App\Models\EducationalGameAttempt::available())
                @foreach ($catalog as $code => $activity)
                    @php $coverSrc = isset($gameCoverPaths[$code]) && $gameCoverPaths[$code] ? asset($gameCoverPaths[$code]) : null; @endphp
                    <a href="{{ route('student.games.index', $profile) }}#{{ $code }}" class="sp-game-card">
                        <div class="sp-game-art">
                            @if ($coverSrc)
                                <img src="{{ $coverSrc }}" alt="" loading="lazy">
                            @else
                                <span class="sp-game-art-placeholder" aria-hidden="true">🎮</span>
                            @endif
                            <div class="sp-game-overlay" aria-hidden="true">
                                <span class="sp-game-play">▶ Jugar</span>
                            </div>
                        </div>
                        <div class="sp-game-info">
                            <span class="sp-game-name">{{ $activity['area'] }}</span>
                        </div>
                    </a>
                @endforeach
            @else
                {{-- Fallback when game model unavailable --}}
                <a href="{{ route('child-profiles.activities.attention', $profile) }}" class="sp-game-card">
                    <div class="sp-game-art"><span class="sp-game-art-placeholder" aria-hidden="true">🎯</span>
                        <div class="sp-game-overlay" aria-hidden="true"><span class="sp-game-play">▶ Jugar</span></div>
                    </div>
                    <div class="sp-game-info"><span class="sp-game-name">Atención</span></div>
                </a>
                <a href="{{ route('child-profiles.activities.memory', $profile) }}" class="sp-game-card">
                    <div class="sp-game-art"><span class="sp-game-art-placeholder" aria-hidden="true">🧠</span>
                        <div class="sp-game-overlay" aria-hidden="true"><span class="sp-game-play">▶ Jugar</span></div>
                    </div>
                    <div class="sp-game-info"><span class="sp-game-name">Memoria</span></div>
                </a>
                <a href="{{ route('child-profiles.activities.reading', $profile) }}" class="sp-game-card">
                    <div class="sp-game-art"><span class="sp-game-art-placeholder" aria-hidden="true">📖</span>
                        <div class="sp-game-overlay" aria-hidden="true"><span class="sp-game-play">▶ Jugar</span></div>
                    </div>
                    <div class="sp-game-info"><span class="sp-game-name">Lectura</span></div>
                </a>
            @endif
        </div>

        @if (\App\Models\EducationalGameAttempt::available())
        <details class="sp-classic">
            <summary>Prácticas clásicas</summary>
            <p style="font-size:.82rem;color:var(--muted);margin:.4rem 0 .3rem">El avance por niveles se consigue en los mapas.</p>
            <div class="sp-classic-list">
                @foreach ($catalog as $activity)
                    @if (isset($activity['route']))
                        <a href="{{ route($activity['route'], $profile) }}">{{ $activity['name'] }}</a>
                    @endif
                @endforeach
            </div>
        </details>
        @endif
    </section>

    {{-- TASKS (compact) --}}
    @if ($activitiesAvailable || $questionnairesAvailable)
    <div class="sp-tasks-row" role="list" aria-label="Tareas asignadas">
        @if ($activitiesAvailable)
        <a href="{{ route('activity-assignments.index', $profile) }}"
           class="sp-task-link {{ $pendingActivities > 0 ? 'sp-task-link--pending' : '' }}" role="listitem">
            <span>
                <span class="sp-task-icon" aria-hidden="true">📋</span>
                Actividades asignadas
            </span>
            @if ($pendingActivities > 0)
                <span class="sp-task-badge">{{ $pendingActivities }} pendientes</span>
            @endif
        </a>
        @endif
        @if ($questionnairesAvailable)
        <a href="{{ route('assigned-questionnaires.index', $profile) }}"
           class="sp-task-link {{ $pendingQuestionnaires > 0 ? 'sp-task-link--pending' : '' }}" role="listitem">
            <span>
                <span class="sp-task-icon" aria-hidden="true">📝</span>
                Cuestionarios
            </span>
            @if ($pendingQuestionnaires > 0)
                <span class="sp-task-badge">{{ $pendingQuestionnaires }} pendientes</span>
            @endif
        </a>
        @endif
    </div>
    @endif

    {{-- ACHIEVEMENTS + PROGRESS --}}
    <section class="sp-section">
        <div class="sp-section-header">
            <h2 class="sp-section-title">
                @if ($ageGroup === 'infantil') Mis logros
                @elseif ($ageGroup === 'adolescente') Seguimiento
                @else Logros y misiones
                @endif
            </h2>
            <a href="{{ route('child-profiles.progress', $profile) }}" class="sp-see-all">Ver historial →</a>
        </div>

        @if ($ageGroup === 'adolescente')
        {{-- Detailed stats for adolescente --}}
        <div class="sp-progress-stats">
            <div class="sp-progress-stat">
                <strong>{{ (int) $completed->total }}</strong>
                <span>Completadas</span>
            </div>
            @if ($rewards)
            <div class="sp-progress-stat">
                <strong>{{ $rewards['earned'] }}</strong>
                <span>Puntos ganados</span>
            </div>
            <div class="sp-progress-stat">
                <strong>{{ $rewards['streak'] }}</strong>
                <span>Días de racha</span>
            </div>
            @endif
            @if ($profile->routine_weekly_target)
            <div class="sp-progress-stat">
                <strong>{{ $weekly }}/{{ $profile->routine_weekly_target }}</strong>
                <span>Rutina semanal</span>
            </div>
            @endif
        </div>
        @else
        {{-- Achievements badges --}}
        <div class="sp-achievements-row">
            @forelse ($achievements as $label => $earned)
                <span class="sp-achievement-badge">{{ $label }}</span>
            @empty
                <p class="sp-achievements-empty">Completa una actividad para conseguir tu primer logro.</p>
            @endforelse
        </div>

        {{-- Routine dots --}}
        @if ($profile->routine_weekly_target)
        <div class="sp-routine-row">
            <span>Rutina: {{ $catalog[$profile->routine_activity]['name'] ?? $profile->routine_activity }}</span>
            <div class="sp-routine-dots" aria-label="{{ $weekly }} de {{ $profile->routine_weekly_target }} sesiones esta semana" role="img">
                @for ($i = 0; $i < $profile->routine_weekly_target; $i++)
                    <div class="sp-routine-dot {{ $i < $weekly ? 'sp-routine-dot--done' : '' }}"></div>
                @endfor
            </div>
            <span style="font-size:.82rem">{{ $weekly }}/{{ $profile->routine_weekly_target }}</span>
        </div>
        @endif
        @endif
    </section>

    {{-- HISTORY (drawer link) --}}
    <div style="text-align:center;padding:.25rem 0">
        <button type="button" class="sp-see-all" style="font-size:.88rem;padding:.35rem .85rem;border:1px solid var(--border);border-radius:2rem;background:var(--white);cursor:pointer;font-family:inherit;color:var(--muted)"
                data-open-modal="sp-history-modal" aria-haspopup="dialog">
            📋 Ver historial de actividades
        </button>
        @if (isset($rewards['equipped']['badge']))
        <span style="font-size:.8rem;color:var(--muted);margin-left:1rem">🏅 Insignia de exploración equipada</span>
        @endif
    </div>

    {{-- ACCOUNT / BACK (not supervised) --}}
    @if (!$supervised && $profile)
    <section class="sp-section" style="padding:1rem 1.4rem">
        <details class="sp-account-details">
            <summary>Configuración y cuenta</summary>
            <div class="sp-account-links">
                <a href="{{ route('child-profiles.professionals', $profile) }}">Gestionar consentimientos</a>
                <a href="{{ route('child-profiles.routine', $profile) }}">Organizar mi rutina</a>
                <a href="{{ route('dashboard') }}">Volver al panel de cuenta</a>
            </div>
        </details>
    </section>
    @endif

    {{-- LEAVE (supervised, hidden — handled by modal; fallback id="salir") --}}
    @if ($supervised)
    <section id="salir" hidden>
        <form method="POST" action="{{ route('student.leave') }}">
            @csrf
            <div class="sp-field">
                <label for="tutor-password">Contraseña del tutor</label>
                <input id="tutor-password" name="password" type="password" autocomplete="current-password" required
                       @error('password') aria-invalid="true" aria-describedby="leave-error" @enderror>
                @error('password') <p class="sp-error" id="leave-error" role="alert">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="sp-btn sp-btn--leave">Volver al panel familiar</button>
        </form>
    </section>
    @endif

</main>{{-- /sp-main --}}


{{-- ═══ EDIT PROFILE MODAL ═══ --}}
@if ($preferencesAvailable)
<dialog data-student-dialog class="sp-modal" id="sp-profile-modal" aria-labelledby="sp-profile-modal-title">
    <div class="sp-modal-header">
        <h2 id="sp-profile-modal-title">Editar perfil</h2>
        <button type="button" class="sp-modal-close" data-close-modal="sp-profile-modal" aria-label="Cerrar">×</button>
    </div>
    <div class="sp-modal-body">
        @if (session('student_modal') === 'sp-profile-modal') <p role="status">{{ session('success') }}</p> @endif
        <form method="POST" action="{{ $supervised ? route('student.preferences') : route('student.own.preferences', $profile) }}">
            @csrf
            @method('PUT')
            @if ($rewards)
            <div class="sp-field">
                <label for="modal-display-name">Nombre visible o apodo</label>
                <input id="modal-display-name" name="student_display_name" type="text" maxlength="32"
                    value="{{ old('student_display_name', $rewards['display_name']) }}"
                    aria-describedby="modal-display-name-hint">
                <small id="modal-display-name-hint" style="font-size:.78rem;color:var(--muted)">
                    Solo se muestra en tu panel. Vacío = usa el nombre del perfil.
                </small>
                @error('student_display_name')<p class="sp-error" role="alert">{{ $message }}</p>@enderror
            </div>
            @endif
            <div class="sp-field">
                <fieldset style="border:none;padding:0;margin:0">
                    <legend style="font-size:.86rem;font-weight:600;color:var(--ink);margin-bottom:.6rem;display:block">Avatar</legend>
                    @foreach (\App\Services\StudentExperience::AVATAR_COLLECTIONS as $group => $keys)
                        <fieldset style="border:none;padding:0;margin:0 0 .75rem">
                            <legend style="font-size:.75rem;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.06em;margin-bottom:.35rem">{{ $group }}</legend>
                            <div class="sp-avatar-cards">
                                @foreach ($keys as $key)
                                    <div class="sp-avatar-card">
                                        <input type="radio" name="student_avatar" value="{{ $key }}" id="modal-av-{{ $key }}"
                                            @checked(old('student_avatar', $profile->student_avatar ?? 'fox') === $key) required>
                                        <label for="modal-av-{{ $key }}">
                                            @php $thumbSrc = $thumbFor($key); @endphp
                                            @if ($thumbSrc)
                                                <img src="{{ $thumbSrc }}" alt="" width="52" height="52"
                                                     style="border-radius:.45rem;object-fit:cover;width:52px;height:52px">
                                            @else
                                                <x-student-avatar :type="$key" size="52" />
                                            @endif
                                            <span>{{ $avatars[$key] }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach
                </fieldset>
                @error('student_avatar')<p class="sp-error" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="sp-field">
                <label for="modal-student-display">Presentación</label>
                <select id="modal-student-display" name="student_display" required>
                    @foreach (\App\Services\StudentExperience::DISPLAYS as $key => $label)
                        <option value="{{ $key }}" @selected(old('student_display', $display) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('student_display')<p class="sp-error" role="alert">{{ $message }}</p>@enderror
            </div>
            <button class="sp-btn sp-btn--primary" style="width:100%;margin-top:.4rem">Guardar cambios</button>
        </form>
    </div>
</dialog>
@endif

{{-- ═══ REWARDS / PERSONALIZATION MODAL ═══ --}}
@if ($rewards)
<dialog data-student-dialog class="sp-modal sp-modal--wide" id="sp-rewards-modal" aria-labelledby="sp-rewards-modal-title">
    <div class="sp-modal-header">
        <h2 id="sp-rewards-modal-title">🎨 Puntos y personalización</h2>
        <button type="button" class="sp-modal-close" data-close-modal="sp-rewards-modal" aria-label="Cerrar">×</button>
    </div>
    <div class="sp-modal-body">
        @if (session('student_modal') === 'sp-rewards-modal') <p role="status">{{ session('success') }}</p> @endif
        @include('partials.student-rewards')
    </div>
</dialog>
@endif

{{-- ═══ HISTORY MODAL ═══ --}}
<dialog data-student-dialog class="sp-modal" id="sp-history-modal" aria-labelledby="sp-history-modal-title">
    <div class="sp-modal-header">
        <h2 id="sp-history-modal-title">📋 Mi recorrido</h2>
        <button type="button" class="sp-modal-close" data-close-modal="sp-history-modal" aria-label="Cerrar">×</button>
    </div>
    <div class="sp-modal-body">
        <p style="font-size:.88rem;margin:0 0 .9rem">
            <a href="{{ route('child-profiles.progress', $profile) }}" style="color:var(--pine);font-weight:600">
                Ver seguimiento completo y filtros ↗
            </a>
        </p>
        <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:.35rem">
            @forelse ($history as $result)
            <li style="display:grid;grid-template-columns:4.5rem 1fr auto;gap:.5rem;align-items:center;padding:.5rem 0;border-bottom:1px solid var(--border);font-size:.85rem">
                <span style="color:var(--muted);font-size:.78rem">{{ $result->created_at?->format('d/m/Y') }}</span>
                <span style="font-weight:600;color:var(--ink)">{{ $catalog[$result->activity_code]['name'] ?? $result->activity_code }}</span>
                <span style="font-size:.75rem;font-weight:600;padding:.12rem .5rem;border-radius:2rem;background:{{ $result->completed ? 'var(--history-complete-bg, var(--pine-light))' : 'var(--history-pending-bg, #f0f0f0)' }};color:{{ $result->completed ? 'var(--history-complete-ink, var(--pine-dark))' : 'var(--muted)' }};white-space:nowrap">
                    {{ $result->completed ? 'Completada' : 'Intento' }}
                </span>
            </li>
            @empty
            <li style="color:var(--muted);font-size:.88rem">Todavía no hay actividades registradas.</li>
            @endforelse
        </ul>
        @include('partials.family-pagination', ['pages' => $history->fragment('sp-history-modal')])
    </div>
</dialog>

@else
<div class="sp-empty">
    <p>El perfil seleccionado ya no está disponible.</p>
    <a href="{{ route('student.exit') }}" class="sp-btn sp-btn--secondary">Salir con contraseña</a>
</div>
@endif

{{-- ═══ EXIT MODAL (supervised) ═══ --}}
@if ($supervised)
<dialog data-student-dialog class="sp-exit-dialog" id="sp-exit-dialog" aria-labelledby="sp-exit-dialog-title">
    <div class="sp-exit-dialog-inner">
        <div class="sp-exit-dialog-head">
            <h2 id="sp-exit-dialog-title">Salir del modo supervisado</h2>
        </div>
        <p class="sp-exit-dialog-desc">Introduce la contraseña del tutor para volver al panel familiar.</p>
        <form method="POST" action="{{ route('student.leave') }}">
            @csrf
            <div class="sp-field">
                <label for="tutor-pwd-modal">Contraseña del tutor</label>
                <input id="tutor-pwd-modal" name="password" type="password"
                       autocomplete="current-password" required autofocus
                       @error('password') aria-invalid="true" aria-describedby="exit-modal-error" @enderror>
                @error('password')<p class="sp-error" id="exit-modal-error" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="sp-exit-dialog-actions">
                <button type="submit" class="sp-btn sp-btn--leave">Volver al panel familiar</button>
                <button type="button" class="sp-btn sp-btn--secondary" data-close-modal="sp-exit-dialog">Cancelar</button>
            </div>
        </form>
    </div>
</dialog>
@endif

@include('partials.foxy-widget')

<script>
(function () {
    /* ── HAMBURGER ── */
    var ham = document.querySelector('.sp-hamburger');
    var spNav = document.getElementById('sp-nav');
    if (ham && spNav) {
        ham.addEventListener('click', function () {
            var open = ham.getAttribute('aria-expanded') === 'true';
            ham.setAttribute('aria-expanded', String(!open));
            spNav.classList.toggle('is-open', !open);
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && spNav.classList.contains('is-open')) {
                spNav.classList.remove('is-open');
                ham.setAttribute('aria-expanded', 'false');
                ham.focus();
            }
        });
    }

    /* ── THEME TOGGLE ── */
    luminaTheme.bindToggle('sp-theme-toggle');
})();
</script>
</body>
</html>
