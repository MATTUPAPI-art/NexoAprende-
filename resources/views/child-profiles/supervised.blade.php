@php
    $stage    = $profile ? \App\Services\StudentExperience::STAGES[$profile->ageGroup()] : null;
    $display  = $profile?->student_display ?? 'default';
    $avatars  = \App\Services\StudentExperience::AVATARS;
    $ageGroup = $profile?->ageGroup() ?? 'preadolescente';
    // World images for zone map (infantil)
    $worldAttention = \App\Services\LuminaAssets::path('world-attention', 'full');
    $worldMemory    = \App\Services\LuminaAssets::path('world-memory',    'full');
    $worldReading   = \App\Services\LuminaAssets::path('world-reading',   'full');
    // Game cover images
    $gameCoverPaths = [
        'attention-dogs'   => \App\Services\LuminaAssets::path('game-cover-attention',   'full'),
        'spot-differences' => \App\Services\LuminaAssets::path('game-cover-differences', 'full'),
        'memory-pairs'     => \App\Services\LuminaAssets::path('game-cover-memory',      'full'),
        'reading-story'    => \App\Services\LuminaAssets::path('game-cover-reading',     'full'),
        'word-search'      => \App\Services\LuminaAssets::path('game-cover-word-search', 'full'),
        'word-guess'       => \App\Services\LuminaAssets::path('game-cover-hangman',     'full'),
    ];
    // Avatar thumb helper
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
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $stage[0] ?? 'Panel del estudiante' }} | Lúmina</title>
    @vite(['resources/css/auth-controls.css'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:opsz,wght@6..12,400;6..12,600;6..12,700;6..12,800&display=swap" rel="stylesheet">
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
            --white:        #ffffff;
            --border:       #D7DED4;
            --shadow-sm:    0 2px 8px rgba(23,37,34,.08);
            --shadow-md:    0 8px 28px rgba(23,37,34,.1);
            --radius:       1rem;
            --ease:         cubic-bezier(.25,.46,.45,.94);

            /* Stage defaults: preadolescente */
            --accent:       var(--pine);
            --accent-dark:  var(--pine-dark);
            --accent-soft:  var(--pine-light);
            --hero-from:    #cde8df;
            --hero-to:      #F7F6F0;
            --hero-text:    #105446;
        }

        [data-stage="infantil"] {
            --accent:       #D99A45;
            --accent-dark:  #875617;
            --accent-soft:  #FFF3D9;
            --hero-from:    #ffedc0;
            --hero-to:      #F7F6F0;
            --hero-text:    #7a4f10;
        }

        [data-stage="adolescente"] {
            --accent:       #172522;
            --accent-dark:  #0d1614;
            --accent-soft:  #d4e8e3;
            --hero-from:    #c8ddd8;
            --hero-to:      #F7F6F0;
            --hero-text:    #172522;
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

        /* ── TOPBAR ─────────────────────────────────── */
        .sp-topbar {
            position: sticky;
            top: 0;
            z-index: 100;
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.75rem 1.25rem;
            background: var(--forest);
            color: #fff;
            box-shadow: 0 2px 12px rgba(0,0,0,.18);
        }

        .sp-brand {
            font-size: 1.1rem;
            font-weight: 800;
            color: var(--amber);
            letter-spacing: -0.02em;
            text-decoration: none;
            flex-shrink: 0;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
        }
        .sp-brand-logo { width: 26px; height: 26px; object-fit: contain; border-radius: 5px; flex-shrink: 0; }

        .sp-nav {
            display: flex;
            gap: 0.25rem;
            flex: 1;
            flex-wrap: wrap;
        }

        .sp-nav a {
            color: rgba(255,255,255,.8);
            text-decoration: none;
            font-size: 0.88rem;
            font-weight: 500;
            padding: 0.35rem 0.75rem;
            border-radius: 2rem;
            transition: background 0.15s, color 0.15s;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }

        .sp-nav a:hover, .sp-nav a:focus-visible {
            background: rgba(255,255,255,.12);
            color: #fff;
        }

        .sp-nav-badge {
            background: var(--amber);
            color: var(--forest);
            font-size: 0.72rem;
            font-weight: 700;
            padding: 0.1rem 0.4rem;
            border-radius: 2rem;
            line-height: 1.4;
        }

        .sp-topbar-end {
            flex-shrink: 0;
            margin-left: auto;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .sp-supervised-badge {
            font-size: 0.78rem;
            font-weight: 600;
            background: rgba(217,154,69,.18);
            color: var(--amber);
            border: 1px solid rgba(217,154,69,.35);
            padding: 0.25rem 0.65rem;
            border-radius: 2rem;
        }

        .sp-back-link {
            font-size: 0.88rem;
            color: rgba(255,255,255,.8);
            text-decoration: none;
            padding: 0.35rem 0.75rem;
            border-radius: 2rem;
            border: 1px solid rgba(255,255,255,.2);
            transition: all 0.15s;
        }

        .sp-back-link:hover, .sp-back-link:focus-visible {
            background: rgba(255,255,255,.12);
            color: #fff;
        }

        .sp-exit-link {
            font-size: 0.82rem;
            font-weight: 700;
            color: var(--amber);
            text-decoration: none;
            padding: 0.3rem 0.8rem;
            border-radius: 2rem;
            border: 1.5px solid rgba(217,154,69,.55);
            background: rgba(217,154,69,.12);
            transition: all 0.15s;
            white-space: nowrap;
            font-family: inherit;
            cursor: pointer;
            line-height: 1.4;
        }

        .sp-exit-link:hover, .sp-exit-link:focus-visible {
            background: var(--amber);
            color: var(--forest);
            border-color: var(--amber);
        }

        /* ── HERO ───────────────────────────────────── */
        .sp-hero {
            background: linear-gradient(160deg, var(--hero-from) 0%, var(--hero-to) 70%);
            padding: 2.5rem 1.5rem 2rem;
            display: grid;
            grid-template-columns: auto 1fr;
            gap: 1.5rem 2rem;
            align-items: start;
            max-width: 1200px;
            margin: 0 auto;
        }

        .sp-avatar {
            grid-row: 1 / 3;
            background: var(--white);
            border-radius: 50%;
            padding: 0.5rem;
            box-shadow: var(--shadow-md);
            width: fit-content;
            align-self: center;
        }

        .sp-hero-info {
            padding-top: 0.25rem;
        }

        .sp-stage {
            display: inline-block;
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--hero-text);
            background: rgba(255,255,255,.65);
            padding: 0.2rem 0.65rem;
            border-radius: 2rem;
            margin-bottom: 0.5rem;
        }

        .sp-hero-info h1 {
            margin: 0 0 0.35rem;
            font-size: 1.9rem;
            font-weight: 800;
            color: var(--ink);
            line-height: 1.1;
        }

        .sp-stage-desc {
            margin: 0 0 0.75rem;
            color: var(--muted);
            font-size: 0.95rem;
        }

        .sp-hero-stats {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin: 0;
        }

        .sp-hero-stat {
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--accent-dark);
            background: rgba(255,255,255,.75);
            padding: 0.2rem 0.65rem;
            border-radius: 2rem;
            border: 1px solid rgba(0,0,0,.07);
        }

        .sp-hero .foxy {
            grid-column: 2;
            margin-top: 0;
            border-left: 3px solid var(--amber);
            background: rgba(255,255,255,.75);
            border-radius: 0.75rem;
            padding: 0.9rem 1rem;
            font-size: 0.9rem;
        }

        @media (max-width: 540px) {
            .sp-hero {
                grid-template-columns: 1fr;
                text-align: center;
            }
            .sp-avatar { grid-row: auto; margin: 0 auto; }
            .sp-hero-info h1 { font-size: 1.5rem; }
            .sp-hero-stats { justify-content: center; }
            .sp-hero .foxy { grid-column: 1; }
        }

        /* ── MAIN GRID ──────────────────────────────── */
        .sp-main {
            max-width: 1200px;
            margin: 0 auto;
            padding: 1.5rem 1.5rem 3rem;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.25rem;
        }

        @media (max-width: 660px) {
            .sp-main { grid-template-columns: 1fr; padding: 1rem; }
        }

        /* ── CARDS ──────────────────────────────────── */
        .sp-card {
            background: var(--white);
            border-radius: var(--radius);
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border);
        }

        .sp-card--activities { grid-column: 1 / -1; }
        .sp-card--leave { grid-column: 1 / -1; }
        .sp-card--account { grid-column: 1 / -1; }

        .sp-card h2 {
            margin: 0 0 1.1rem;
            font-size: 1rem;
            font-weight: 700;
            color: var(--ink);
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding-bottom: 0.6rem;
            border-bottom: 2px solid var(--accent-soft);
        }

        /* ── ACTIVITY GRID ──────────────────────────── */
        .sp-activity-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 0.75rem;
            margin-bottom: 1rem;
        }

        .sp-activity-item {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            padding: 0.9rem 1rem;
            border-radius: 0.75rem;
            border: 2px solid var(--border);
            background: var(--cream);
            color: var(--ink);
            text-decoration: none;
            font-size: 0.92rem;
            font-weight: 600;
            transition: border-color 0.15s, background 0.15s, transform 0.15s;
        }

        .sp-activity-item:hover, .sp-activity-item:focus-visible {
            border-color: var(--accent);
            background: var(--accent-soft);
            transform: translateY(-2px);
            outline: none;
        }

        .sp-activity-item--featured {
            grid-column: 1 / -1;
            background: var(--accent);
            border-color: var(--accent);
            color: #fff;
            padding: 1.1rem 1.25rem;
            font-size: 1rem;
        }

        .sp-activity-item--featured:hover, .sp-activity-item--featured:focus-visible {
            background: var(--accent-dark);
            border-color: var(--accent-dark);
            color: #fff;
        }

        .sp-activity-icon { font-size: 1.4rem; flex-shrink: 0; }

        .sp-activity-item--assigned { border-color: rgba(23,107,91,.3); }

        .sp-activity-item--cover {
            flex-direction: column;
            align-items: flex-start;
            padding: 0;
            overflow: hidden;
        }
        .sp-activity-cover {
            width: 100%; height: 110px;
            object-fit: cover;
            display: block;
            border-radius: 0.6rem 0.6rem 0 0;
        }
        .sp-activity-item--cover > span {
            padding: 0.55rem 0.75rem;
        }

        .sp-badge {
            margin-left: auto;
            background: var(--amber);
            color: var(--forest);
            font-size: 0.75rem;
            font-weight: 700;
            padding: 0.1rem 0.5rem;
            border-radius: 2rem;
            line-height: 1.5;
        }

        .sp-classic {
            margin-top: 0.5rem;
            border: 1px solid var(--border);
            border-radius: 0.75rem;
            padding: 0.75rem 1rem;
        }

        .sp-classic summary {
            cursor: pointer;
            font-size: 0.88rem;
            color: var(--muted);
            font-weight: 500;
            user-select: none;
            list-style: none;
        }

        .sp-classic summary::-webkit-details-marker { display: none; }
        .sp-classic summary::before { content: '▸ '; }
        .sp-classic[open] summary::before { content: '▾ '; }

        .sp-classic p {
            font-size: 0.84rem;
            color: var(--muted);
            margin: 0.5rem 0;
        }

        .sp-classic-list {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }

        .sp-classic-list a {
            font-size: 0.85rem;
            color: var(--pine);
            text-decoration: none;
            padding: 0.3rem 0.75rem;
            border-radius: 2rem;
            border: 1px solid var(--pine-light);
            background: var(--pine-light);
            transition: background 0.15s;
        }

        .sp-classic-list a:hover { background: #c3dfd7; }

        /* ── ACHIEVEMENTS ───────────────────────────── */
        .sp-routine {
            font-size: 0.9rem;
            color: var(--muted);
            margin: 0 0 1rem;
            padding: 0.65rem 0.9rem;
            background: var(--accent-soft);
            border-radius: 0.6rem;
            border-left: 3px solid var(--accent);
        }

        .sp-routine-empty {
            font-size: 0.88rem;
            color: var(--muted);
            font-style: italic;
            margin: 0 0 1rem;
        }

        .sp-achievements {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .sp-achievement-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-dark) 100%);
            color: #fff;
            font-size: 0.82rem;
            font-weight: 600;
            padding: 0.35rem 0.85rem;
            border-radius: 2rem;
        }

        .sp-achievements p {
            font-size: 0.88rem;
            color: var(--muted);
            font-style: italic;
            margin: 0;
        }

        /* ── HISTORY ────────────────────────────────── */
        .sp-progress-link {
            margin: 0 0 0.75rem;
            font-size: 0.88rem;
        }

        .sp-progress-link a {
            color: var(--pine);
            text-decoration: none;
            font-weight: 500;
        }

        .sp-progress-link a:hover { text-decoration: underline; }

        .sp-history {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .sp-history li {
            display: grid;
            grid-template-columns: 5rem 1fr auto auto;
            gap: 0.5rem;
            align-items: center;
            padding: 0.55rem 0;
            border-bottom: 1px solid var(--border);
            font-size: 0.85rem;
        }

        .sp-history li:last-child { border-bottom: none; }

        .sp-history-date { color: var(--muted); font-size: 0.8rem; }
        .sp-history-name { font-weight: 600; color: var(--ink); }
        .sp-history-score { color: var(--muted); font-size: 0.82rem; }

        .sp-history-status {
            font-size: 0.75rem;
            font-weight: 600;
            padding: 0.15rem 0.5rem;
            border-radius: 2rem;
            background: #f0f0f0;
            color: var(--muted);
            white-space: nowrap;
        }

        .sp-history-status--done {
            background: var(--pine-light);
            color: var(--pine-dark);
        }

        @media (max-width: 540px) {
            .sp-history li {
                grid-template-columns: 1fr auto;
                grid-template-rows: auto auto;
            }
            .sp-history-date { grid-column: 1; color: var(--muted); }
            .sp-history-name { grid-column: 1; }
            .sp-history-score { font-size: 0.78rem; }
        }

        /* ── PREFERENCES ────────────────────────────── */
        .sp-field {
            margin-bottom: 1rem;
        }

        .sp-field label {
            display: block;
            font-size: 0.88rem;
            font-weight: 600;
            color: var(--ink);
            margin-bottom: 0.4rem;
        }

        .sp-field select, .sp-field input[type="password"], .sp-field input[type="text"] {
            width: 100%;
            padding: 0.65rem 0.9rem;
            border: 2px solid var(--border);
            border-radius: 0.6rem;
            background: var(--cream);
            font-family: inherit;
            font-size: 0.95rem;
            color: var(--ink);
            transition: border-color 0.15s;
            appearance: auto;
        }

        .sp-field select:focus, .sp-field input:focus {
            outline: none;
            border-color: var(--accent);
        }

        .sp-error {
            font-size: 0.84rem;
            color: #c0392b;
            margin: 0.3rem 0 0;
        }

        [role="status"] {
            font-size: 0.9rem;
            color: var(--pine-dark);
            background: var(--pine-light);
            padding: 0.5rem 0.75rem;
            border-radius: 0.5rem;
            margin-bottom: 1rem;
        }

        /* ── BUTTONS ────────────────────────────────── */
        .sp-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            padding: 0.7rem 1.5rem;
            border-radius: 0.65rem;
            font-family: inherit;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            border: 2px solid transparent;
            transition: all 0.15s var(--ease);
        }

        .sp-btn--secondary {
            background: var(--accent-soft);
            color: var(--accent-dark);
            border-color: var(--accent-soft);
        }

        .sp-btn--secondary:hover {
            background: var(--accent);
            color: #fff;
        }

        .sp-btn--leave {
            background: var(--forest);
            color: #fff;
        }

        .sp-btn--leave:hover {
            background: #0d1614;
        }

        .sp-btn:focus-visible {
            outline: 3px solid var(--amber);
            outline-offset: 2px;
        }

        /* ── ACCOUNT LINKS ──────────────────────────── */
        .sp-account-links {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .sp-account-links a {
            color: var(--pine);
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 500;
            padding: 0.5rem 0;
            border-bottom: 1px solid var(--border);
            transition: color 0.15s;
        }

        .sp-account-links a:last-child { border-bottom: none; }
        .sp-account-links a:hover { color: var(--pine-dark); text-decoration: underline; }

        /* ── EMPTY / NOT FOUND ──────────────────────── */
        .sp-empty {
            max-width: 540px;
            margin: 4rem auto;
            padding: 2rem;
            text-align: center;
            background: var(--white);
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
        }

        /* ── PAGINATION (from partials) ─────────────── */
        nav[aria-label="Paginación"] { margin-top: 0.75rem; }

        /* ── ADVENTURE ZONES (infantil) ─────────────── */
        .sp-zone-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
        }

        @media (max-width: 600px) {
            .sp-zone-grid { grid-template-columns: 1fr; }
        }

        .sp-zone {
            display: flex;
            flex-direction: column;
            border-radius: 1.25rem;
            text-decoration: none;
            overflow: hidden;
            border: 2px solid transparent;
            box-shadow: var(--shadow-sm);
            transition: transform 0.2s var(--ease), box-shadow 0.2s, border-color 0.2s;
        }

        .sp-zone:hover, .sp-zone:focus-visible {
            transform: translateY(-4px);
            box-shadow: var(--shadow-md);
            border-color: var(--accent);
            outline: none;
        }

        .sp-zone-art {
            height: 100px;
            display: flex;
            align-items: center;
            justify-content: center;
            background-size: cover;
            background-position: center;
            position: relative;
            overflow: hidden;
        }

        .sp-zone-art::after {
            content: '';
            position: absolute; inset: 0;
            background: linear-gradient(to bottom, transparent 40%, rgba(255,255,255,.75) 100%);
            pointer-events: none;
        }

        .sp-zone--attention .sp-zone-art { background-color: #fff3c4; }
        .sp-zone--memory .sp-zone-art    { background-color: #c8f0e3; }
        .sp-zone--reading .sp-zone-art   { background-color: #d4e8ff; }

        .sp-zone-info {
            padding: 0.9rem 1rem 1.1rem;
            background: var(--white);
            flex: 1;
        }

        .sp-zone-info strong {
            display: block;
            font-size: 0.95rem;
            font-weight: 700;
            color: var(--ink);
            margin-bottom: 0.2rem;
        }

        .sp-zone-info span {
            font-size: 0.82rem;
            color: var(--muted);
        }

        /* ── XP BAR (preadolescente) ─────────────────── */
        .sp-xp-row {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            margin-top: 0.65rem;
        }

        .sp-xp-label {
            font-size: 0.72rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--hero-text);
            opacity: 0.7;
            white-space: nowrap;
        }

        .sp-xp-track {
            flex: 1;
            height: 7px;
            background: rgba(0,0,0,.12);
            border-radius: 4px;
            overflow: hidden;
        }

        .sp-xp-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--accent), var(--amber));
            border-radius: 4px;
        }

        .sp-xp-count {
            font-size: 0.75rem;
            font-weight: 700;
            color: var(--hero-text);
            white-space: nowrap;
        }

        /* ── REWARDS STATS ──────────────────────────── */
        .sr-stats {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            margin-bottom: 1.1rem;
        }

        .sr-stat {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.1rem;
            background: var(--accent-soft);
            border-radius: 0.75rem;
            padding: 0.65rem 1rem;
            min-width: 70px;
        }

        .sr-stat-value {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--accent-dark);
            line-height: 1;
        }

        .sr-stat-label {
            font-size: 0.72rem;
            font-weight: 600;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .sr-stat--streak .sr-stat-value { color: var(--amber); }

        .sr-form { display: grid; gap: 0.75rem; }

        /* ── STAGE HERO ATMOSPHERE ───────────────────── */
        [data-stage="infantil"] .sp-hero {
            position: relative;
            overflow: hidden;
        }

        [data-stage="infantil"] .sp-hero::after {
            content: '';
            position: absolute;
            bottom: -30px;
            right: -30px;
            width: 160px;
            height: 160px;
            border-radius: 50%;
            background: rgba(217,154,69,.1);
            pointer-events: none;
        }

        [data-stage="preadolescente"] .sp-hero::after {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 180px;
            height: 100%;
            background: linear-gradient(to left, rgba(23,107,91,.06), transparent);
            pointer-events: none;
        }

        /* ── STAGE BODY BACKGROUNDS ────────────────────── */
        body[data-stage="infantil"] {
            background: #fff8ed;
        }

        body[data-stage="adolescente"] {
            background: #f0f4f8;
        }

        /* Infantil: más redondeado y cálido */
        [data-stage="infantil"] .sp-card {
            border-radius: 1.5rem;
        }

        [data-stage="infantil"] .sp-zone {
            border-radius: 1.5rem;
        }

        /* Adolescente: bordes más limpios */
        [data-stage="adolescente"] .sp-card {
            border-radius: 0.75rem;
        }

        /* Racha en infantil con color más festivo */
        [data-stage="infantil"] .sr-stat--streak .sr-stat-value {
            font-size: 1.9rem;
        }
        [data-stage="infantil"] .sp-activity-item--featured { color: #172522; }

        /* Hero infantil más festivo */
        [data-stage="infantil"] .sp-stage {
            background: linear-gradient(135deg, #ffd97d, #ffb84d);
            color: #7a4f10;
        }

        [data-stage="infantil"] .sp-hero-info h1 {
            font-size: 2.2rem;
        }

        /* Hero adolescente más austero */
        [data-stage="adolescente"] .sp-hero {
            background: linear-gradient(160deg, #d8e8f0 0%, #f0f4f8 70%);
        }

        [data-stage="adolescente"] .sp-stage {
            background: rgba(23,37,34,.08);
            color: var(--forest);
        }

        /* ── HAMBURGER (todos los tamaños) ─────── */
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
            background: var(--forest); padding: .5rem 1.25rem 1rem; flex-direction: column;
            gap: 0; border-top: 1px solid rgba(255,255,255,.12);
            z-index: 200; box-shadow: 0 8px 24px rgba(0,0,0,.18);
        }
        .sp-nav.is-open { display: flex; }
        .sp-nav a { padding: .65rem .75rem; border-radius: .4rem; font-size: .95rem; }

        /* ── THEME TOGGLE ───────────────────────── */
        .sp-theme-btn {
            background: none; border: 1px solid rgba(255,255,255,.2);
            border-radius: 2rem; cursor: pointer; color: rgba(255,255,255,.75);
            font-family: inherit; font-size: .78rem; font-weight: 600;
            padding: .25rem .65rem; transition: all .15s; flex-shrink: 0;
        }
        .sp-theme-btn:hover { background: rgba(255,255,255,.12); color: #fff; }

        /* ── EXIT MODAL ─────────────────────────── */
        .sp-exit-dialog {
            padding: 0; border: none;
            border-radius: 1.25rem;
            box-shadow: 0 20px 60px rgba(23,37,34,.35);
            max-width: min(26rem, calc(100vw - 2rem));
            width: 100%;
            background: #fff;
        }
        .sp-exit-dialog::backdrop {
            background: rgba(23,37,34,.6);
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
        }
        .sp-exit-dialog-inner {
            padding: 1.75rem 1.75rem 1.5rem;
        }
        .sp-exit-dialog-head {
            display: flex; align-items: center; gap: .75rem;
            margin-bottom: 1rem;
        }
        .sp-exit-dialog-head h2 {
            margin: 0; font-size: 1.1rem; font-weight: 800; color: var(--ink);
        }
        .sp-exit-dialog-desc {
            color: var(--muted); font-size: .9rem; margin: 0 0 1.25rem;
            line-height: 1.6;
        }
        .sp-exit-dialog-actions {
            display: flex; gap: .6rem; flex-wrap: wrap; margin-top: 1rem;
        }
        .sp-exit-dialog-actions .sp-btn { flex: 1; justify-content: center; }

        /* ── AVATAR CARDS (picker) ───────────────── */
        .sp-avatar-cards {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(72px, 1fr));
            gap: .5rem; margin-block: .6rem;
        }
        .sp-avatar-card {
            position: relative;
        }
        .sp-avatar-card input[type="radio"] {
            position: absolute; opacity: 0; width: 0; height: 0;
        }
        .sp-avatar-card label {
            display: flex; flex-direction: column; align-items: center;
            gap: .3rem; padding: .5rem .4rem;
            border: 2px solid var(--border); border-radius: .75rem;
            background: #fafaf8; cursor: pointer;
            transition: border-color .15s, background .15s;
            font-size: .72rem; font-weight: 600; color: var(--muted);
            text-align: center;
        }
        .sp-avatar-card input[type="radio"]:checked + label {
            border-color: var(--accent); background: var(--accent-soft);
            color: var(--accent-dark);
        }
        .sp-avatar-card label:hover { border-color: var(--accent); }
        .sp-avatar-card input[type="radio"]:focus-visible + label {
            outline: 3px solid var(--amber); outline-offset: 2px;
        }

        /* ── WORLD STRIPS (preadolescente / adolescente) ── */
        .sp-world-strips {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 4px;
            margin: -1.5rem -1.5rem 1.25rem;
            border-radius: var(--radius) var(--radius) 0 0;
            overflow: hidden;
            height: 70px;
        }
        .sp-world-strip {
            background-size: cover;
            background-position: center;
            position: relative;
        }
        .sp-world-strip::after {
            content: '';
            position: absolute; inset: 0;
            background: linear-gradient(to bottom, rgba(23,37,34,.15), rgba(23,37,34,.5));
        }

        /* ── DESKTOP IMPROVEMENTS ───────────────── */
        @media (min-width: 760px) {
            .sp-main {
                grid-template-columns: 3fr 2fr;
            }
            .sp-card--continue,
            .sp-card--zones,
            .sp-card--games,
            .sp-card--activities,
            .sp-card--history,
            .sp-card--preferences,
            .sp-card--rewards,
            .sp-card--leave,
            .sp-card--account { grid-column: 1 / -1; }
        }

        /* ── QUICK ACTIONS ─────────────────────── */
        .sp-quick-bar {
            background: var(--white);
            border-bottom: 1px solid var(--border);
            padding: .6rem 1.25rem;
            display: flex;
            gap: .5rem;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
        }
        .sp-quick-bar::-webkit-scrollbar { display: none; }
        .sp-quick-action {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: .22rem;
            padding: .45rem .7rem;
            border-radius: .75rem;
            text-decoration: none;
            font-size: .72rem;
            font-weight: 700;
            color: var(--ink);
            border: 1.5px solid var(--border);
            background: var(--cream);
            white-space: nowrap;
            transition: background .15s, border-color .15s, transform .12s;
            flex-shrink: 0;
        }
        .sp-quick-action:hover, .sp-quick-action:focus-visible {
            background: var(--accent-soft);
            border-color: var(--accent);
            color: var(--accent-dark);
            transform: translateY(-2px);
            outline: none;
        }
        .sp-quick-action-icon {
            font-size: 1.3rem; line-height: 1;
        }
        .sp-quick-action--badge { position: relative; }
        .sp-quick-action--badge::after {
            content: attr(data-badge);
            position: absolute; top: .2rem; right: .2rem;
            background: var(--amber); color: var(--forest);
            font-size: .6rem; font-weight: 700; line-height: 1;
            padding: .1rem .3rem; border-radius: 2rem;
            min-width: .9rem; text-align: center;
        }

        /* ── HERO EDIT BUTTON ───────────────────── */
        .sp-hero-edit {
            display: inline-flex; align-items: center; gap: .3rem;
            font-size: .8rem; font-weight: 600;
            color: var(--accent); text-decoration: none;
            padding: .2rem .7rem; border-radius: 2rem;
            border: 1.5px solid currentColor;
            transition: background .15s, color .15s;
            margin-top: .4rem;
        }
        .sp-hero-edit:hover { background: var(--accent); color: #fff; }

        /* ── GAMES 3-COL GRID ───────────────────── */
        .sp-card--games .sp-activity-grid {
            grid-template-columns: repeat(3, 1fr);
        }
        @media (max-width: 600px) {
            .sp-card--games .sp-activity-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 360px) {
            .sp-card--games .sp-activity-grid { grid-template-columns: 1fr; }
        }

        /* ── ENTRANCE ANIMATIONS ────────────────── */
        @keyframes sp-enter {
            from { opacity: 0; transform: translateY(14px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .sp-card {
            animation: sp-enter .38s var(--ease) both;
        }
        .sp-main > .sp-card:nth-child(1) { animation-delay: .04s; }
        .sp-main > .sp-card:nth-child(2) { animation-delay: .09s; }
        .sp-main > .sp-card:nth-child(3) { animation-delay: .14s; }
        .sp-main > .sp-card:nth-child(4) { animation-delay: .18s; }
        .sp-main > .sp-card:nth-child(5) { animation-delay: .22s; }
        .sp-main > .sp-card:nth-child(6) { animation-delay: .26s; }
        .sp-main > .sp-card:nth-child(n+7) { animation-delay: .3s; }

        /* ── MÁS OPCIONES ───────────────────────── */
        .sp-mas-wrap {
            grid-column: 1 / -1;
            border: 1.5px dashed var(--border);
            border-radius: var(--radius);
        }
        .sp-mas-wrap summary {
            cursor: pointer; list-style: none;
            font-family: inherit; font-size: .88rem; font-weight: 600;
            color: var(--muted); padding: .9rem 1.25rem;
            display: flex; align-items: center; gap: .4rem;
            user-select: none; border-radius: var(--radius);
        }
        .sp-mas-wrap summary::-webkit-details-marker { display: none; }
        .sp-mas-wrap summary::before { content: '▸'; font-size: .8em; }
        .sp-mas-wrap[open] summary::before { content: '▾'; }
        .sp-mas-wrap summary:focus-visible { outline: 2px solid var(--amber); outline-offset: 2px; }
        .sp-mas-inner {
            display: grid; gap: 1.25rem;
            padding: 0 1.25rem 1.25rem;
        }

        /* ── CONTINUE CARD ──────────────────────── */
        .sp-continue-wrap {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
        }
        .sp-continue-label {
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--muted);
            margin: 0 0 0.25rem;
        }
        .sp-continue-name {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--ink);
            margin: 0 0 0.2rem;
        }
        .sp-continue-meta {
            font-size: 0.82rem;
            color: var(--muted);
            margin: 0;
        }

        @media (prefers-reduced-motion: reduce) {
            * { transition: none !important; animation: none !important; }
            .sp-card { animation: none !important; }
        }
    </style>
</head>
<body data-stage="{{ $ageGroup }}" data-display="{{ $display }}"
    data-stage-theme="{{ \App\Services\StudentExperience::STAGE_THEMES[$ageGroup] }}"
    data-student-theme="{{ $rewards['theme'] ?? 'system' }}" data-student-palette="{{ $rewards['equipped']['palette'] ?? '' }}"
    data-student-frame="{{ $rewards['equipped']['frame'] ?? '' }}">
<style>
    :is([data-student-theme="night"], [data-color-mode="dark"] [data-student-theme="system"]) {
        color-scheme: dark;
        --cream: #172522; --white: #243a33; --ink: #f7f6f0; --muted: #c0cfc6; --border: #486057;
    }
    :is([data-student-theme="night"], [data-color-mode="dark"] [data-student-theme="system"]) .sp-card {
        background: var(--white); color: var(--ink);
    }
    :is([data-student-theme="night"], [data-color-mode="dark"] [data-student-theme="system"]) .sp-hero {
        --hero-to: #dcefe4;
        --ink: #25342f; --muted: #405751;
        color: var(--ink);
    }
    .sp-hero a { color: var(--pine-dark); }
    :is([data-student-theme="night"], [data-color-mode="dark"] [data-student-theme="system"]) .sp-history-status {
        background: #2a3f35; color: #c0cfc6;
    }
    :is([data-student-theme="night"], [data-color-mode="dark"] [data-student-theme="system"]) .sp-history-status--done {
        background: #1a3a2e; color: #7ecbab;
    }
    :is([data-student-theme="night"], [data-color-mode="dark"] [data-student-theme="system"]) .sp-exit-dialog {
        background: #1d3330; color: #f7f6f0;
    }
    :is([data-student-theme="night"], [data-color-mode="dark"] [data-student-theme="system"]) .sp-field select,
    :is([data-student-theme="night"], [data-color-mode="dark"] [data-student-theme="system"]) .sp-field input[type="text"],
    :is([data-student-theme="night"], [data-color-mode="dark"] [data-student-theme="system"]) .sp-field input[type="password"] {
        background: #1d3330; color: #f7f6f0; border-color: #486057;
    }
    :is([data-student-theme="night"], [data-color-mode="dark"] [data-student-theme="system"]) .sp-avatar-card label {
        background: #1d3330; border-color: #486057; color: #c0cfc6;
    }
    :is([data-student-theme="night"], [data-color-mode="dark"] [data-student-theme="system"]) .sp-avatar-card input[type="radio"]:checked + label {
        border-color: var(--accent); background: rgba(23,107,91,.25);
    }
    :is([data-student-theme="night"], [data-color-mode="dark"] [data-student-theme="system"]) .sp-classic { border-color: #486057; }
    :is([data-student-theme="night"], [data-color-mode="dark"] [data-student-theme="system"]) .sp-classic-list a {
        background: rgba(23,107,91,.2); border-color: rgba(23,107,91,.4); color: #7ecbab;
    }
    :is([data-student-theme="night"], [data-color-mode="dark"] [data-student-theme="system"]) .sp-activity-item {
        background: #1d3330; border-color: #486057;
    }
    :is([data-student-theme="night"], [data-color-mode="dark"] [data-student-theme="system"]) .sp-activity-item--featured { color: #f7f6f0; }
    :is([data-student-theme="night"], [data-color-mode="dark"] [data-student-theme="system"]) .sp-zone-info { background: #243a33; }
    :is([data-student-theme="night"], [data-color-mode="dark"] [data-student-theme="system"]) .sp-account-links a {
        color: #7ecbab; border-color: #486057;
    }
    :is([data-student-theme="night"], [data-color-mode="dark"] [data-student-theme="system"]) .sp-continue-name { color: #f7f6f0; }
    :is([data-student-theme="night"], [data-color-mode="dark"] [data-student-theme="system"]) :is(.sp-progress-link a, .sp-avatar-card input:checked + label > span, .sr-stat-value) { color: #9bd7c2; }
    :is([data-student-theme="night"], [data-color-mode="dark"] [data-student-theme="system"]) .sr-stat { background: #1d3330; }
    @media (max-width: 480px) {
        .sp-topbar { gap: .5rem; padding-inline: .75rem; flex-wrap: wrap; }
        .sp-topbar-end { gap: .4rem; }
    }
    [data-student-palette="bosque"] .sp-main { background:#dcefe4; border-radius:1rem; }
    [data-student-palette="cielo"] .sp-main { background:#def0ff; border-radius:1rem; }
    [data-student-frame="marco-dorado"] .sp-avatar { outline:4px solid #d99a45; }
    .sp-avatar-picker { display:flex; gap:.5rem; flex-wrap:wrap; margin-block:.5rem; }
    .sp-avatar-picker label { display:flex; align-items:center; gap:.25rem; padding:.3rem; }
    .sp-card--rewards form { display:grid; gap:.5rem; }
</style>

    @php $luminaLogo = \App\Services\LuminaAssets::path('lumina-logo', 'full'); @endphp
    <!-- TOPBAR -->
    <header class="sp-topbar">
        <span class="sp-brand">@if($luminaLogo)<img class="sp-brand-logo" src="{{ asset($luminaLogo) }}" alt="" aria-hidden="true">@endif Lúmina</span>

        @if ($profile)
        <button class="sp-hamburger" aria-expanded="false" aria-controls="sp-nav" aria-label="Abrir menú de navegación">
            <span></span><span></span><span></span>
        </button>
        <nav id="sp-nav" class="sp-nav" aria-label="Navegación del estudiante">
            @if (\App\Models\EducationalGameAttempt::available())
                <a href="{{ route('student.games.index', $profile) }}">Actividades</a>
            @endif
            @if ($activitiesAvailable)
                <a href="{{ route('activity-assignments.index', $profile) }}">
                    Tareas
                    @if ($pendingActivities > 0)<span class="sp-nav-badge">{{ $pendingActivities }}</span>@endif
                </a>
            @endif
            @if ($questionnairesAvailable)
                <a href="{{ route('assigned-questionnaires.index', $profile) }}">
                    Cuestionarios
                    @if ($pendingQuestionnaires > 0)<span class="sp-nav-badge">{{ $pendingQuestionnaires }}</span>@endif
                </a>
            @endif
            @if ($rewards)
                <a href="#recompensas">Personalización</a>
            @endif
            <a href="{{ route('child-profiles.progress', $profile) }}">Mi progreso</a>
        </nav>
        @endif

        <div class="sp-topbar-end">
            <button type="button" class="sp-theme-btn" id="sp-theme-toggle" aria-label="Cambiar tema de color" title="Claro / Oscuro / Sistema">☀</button>
            @if ($supervised)
                <span class="sp-supervised-badge">Modo supervisado</span>
                <button type="button" class="sp-exit-link" data-exit-modal aria-haspopup="dialog">Salir →</button>
            @elseif ($profile)
                <a href="{{ route('dashboard') }}" class="sp-back-link">← Volver</a>
            @endif
        </div>
    </header>

    @if ($profile)

    <!-- QUICK ACTIONS BAR -->
    <nav class="sp-quick-bar" aria-label="Accesos directos">
        @if (\App\Models\EducationalGameAttempt::available())
        <a class="sp-quick-action" href="{{ route('student.games.index', $profile) }}">
            <span class="sp-quick-action-icon" aria-hidden="true">🗺</span>Juegos
        </a>
        @endif
        @if ($activitiesAvailable)
        <a class="sp-quick-action {{ $pendingActivities > 0 ? 'sp-quick-action--badge' : '' }}" href="{{ route('activity-assignments.index', $profile) }}"
           @if($pendingActivities > 0) data-badge="{{ $pendingActivities }}" @endif>
            <span class="sp-quick-action-icon" aria-hidden="true">📋</span>Tareas
        </a>
        @endif
        @if ($questionnairesAvailable)
        <a class="sp-quick-action {{ $pendingQuestionnaires > 0 ? 'sp-quick-action--badge' : '' }}" href="{{ route('assigned-questionnaires.index', $profile) }}"
           @if($pendingQuestionnaires > 0) data-badge="{{ $pendingQuestionnaires }}" @endif>
            <span class="sp-quick-action-icon" aria-hidden="true">📝</span>Cuestionarios
        </a>
        @endif
        @if ($rewards)
        <a class="sp-quick-action" href="#recompensas">
            <span class="sp-quick-action-icon" aria-hidden="true">🎨</span>Personalización
        </a>
        @endif
        <a class="sp-quick-action" href="{{ route('child-profiles.progress', $profile) }}">
            <span class="sp-quick-action-icon" aria-hidden="true">📊</span>Mi progreso
        </a>
    </nav>

    <!-- HERO -->
    <section class="sp-hero">
        <div class="sp-avatar">
            <x-student-avatar :type="($rewards['equipped']['avatar'] ?? null) === 'ilustracion-lunar' ? 'lunar' : ($profile->student_avatar ?? 'fox')" size="96" />
        </div>

        <div class="sp-hero-info">
            <p class="sp-stage">{{ $stage[0] ?? 'Exploradores' }}</p>
            <h1>{{ $rewards['display_name'] ?? $profile->name }}</h1>
            @if ($preferencesAvailable)
            <a class="sp-hero-edit" href="#personalización">✎ Editar perfil</a>
            @endif
            <p class="sp-stage-desc">{{ $stage[1] ?? '' }}</p>
            <p class="sp-hero-stats">
                <span class="sp-hero-stat">{{ (int) $completed->total }} actividades</span>
                @if (count($achievements) > 0)
                    <span class="sp-hero-stat">{{ count($achievements) }} {{ count($achievements) === 1 ? 'logro' : 'logros' }}</span>
                @endif
                @if ($profile->routine_weekly_target)
                    <span class="sp-hero-stat">Rutina {{ $weekly }}/{{ $profile->routine_weekly_target }}</span>
                @endif
            </p>
            @if ($ageGroup === 'preadolescente' && $rewards)
            <div class="sp-xp-row">
                <a class="sp-xp-label" href="#recompensas">Canjes</a>
                @if ($rewards['next_cost'])
                    @php $rewardProgress = min($rewards['next_cost'], $rewards['balance']); @endphp
                    <div class="sp-xp-track" role="progressbar" aria-label="Saldo para el próximo canje"
                         aria-valuemin="0" aria-valuemax="{{ $rewards['next_cost'] }}" aria-valuenow="{{ $rewardProgress }}">
                        <div class="sp-xp-fill" style="width: {{ 100 * $rewardProgress / $rewards['next_cost'] }}%"></div>
                    </div>
                @endif
                <span class="sp-xp-count">{{ $rewards['balance'] }} puntos</span>
            </div>
            @endif
        </div>

        <x-foxy :message="\App\Services\FoxyGuide::WELCOME[$profile->ageGroup()]" :guide="!$supervised" :profile="$profile" :accessory="$rewards['equipped']['foxy'] ?? null" :outfit="$rewards['equipped']['foxy_outfit'] ?? null" />
        @if ($supervised)
            @foreach ($linkedProfessionals as $linkedProfessional)
                <p><a href="{{ route('child-profiles.professionals.presentation', [$profile, $linkedProfessional]) }}">{{ $linkedProfessional->user->name }} · Profesional vinculado</a></p>
            @endforeach
        @endif
        @if (isset($rewards['equipped']['badge']))<p>Insignia de exploración equipada</p>@endif
    </section>

    <!-- MAIN -->
    <main class="sp-main">
        <!-- CONTINUAR AVENTURA -->
        @if ($openAdventure || $lastAdventure)
        @php $adventure = $openAdventure?->game ?? $lastAdventure->activity_code; @endphp
        <section class="sp-card sp-card--continue">
            <h2>Continuar aventura</h2>
            <div class="sp-continue-wrap">
                <div>
                    <p class="sp-continue-label">{{ $openAdventure ? 'Partida en curso' : 'Última actividad' }}</p>
                    <p class="sp-continue-name">{{ $catalog[$adventure]['name'] }}</p>
                    <p class="sp-continue-meta">{{ ($openAdventure ?? $lastAdventure)->created_at?->diffForHumans() }}{{ $openAdventure ? ' · Nivel '.$openAdventure->level : ($lastAdventure->completed ? ' · Completada' : ' · Intento') }}</p>
                </div>
                <a href="{{ $openAdventure ? route('student.games.show', [$profile, $openAdventure]) : route('student.games.index', $profile).'#'.$adventure }}" class="sp-btn sp-btn--secondary">{{ $openAdventure ? 'Retomar partida' : 'Seguir jugando' }} →</a>
            </div>
        </section>
        @endif

        <!-- ZONE MAP (infantil) -->
        @if ($ageGroup === 'infantil' && \App\Models\EducationalGameAttempt::available())
        <section class="sp-card sp-card--zones">
            <h2>Elige tu mundo de aventuras</h2>
            <div class="sp-zone-grid">
                <a href="{{ route('student.games.index', $profile) }}{{ isset($catalog['attention-dogs']) ? '#attention-dogs' : (isset($catalog['spot-differences']) ? '#spot-differences' : '') }}" class="sp-zone sp-zone--attention">
                    <div class="sp-zone-art"@if($worldAttention) style="background-image:url('{{ asset($worldAttention) }}')"@endif></div>
                    <div class="sp-zone-info">
                        <strong>Jardín de la Atención</strong>
                        <span>Busca, compara y descubre</span>
                    </div>
                </a>
                <a href="{{ route('student.games.index', $profile) }}{{ isset($catalog['memory-pairs']) ? '#memory-pairs' : '' }}" class="sp-zone sp-zone--memory">
                    <div class="sp-zone-art"@if($worldMemory) style="background-image:url('{{ asset($worldMemory) }}')"@endif></div>
                    <div class="sp-zone-info">
                        <strong>Torre de los Recuerdos</strong>
                        <span>Empareja y memoriza</span>
                    </div>
                </a>
                <a href="{{ route('student.games.index', $profile) }}{{ isset($catalog['reading-story']) ? '#reading-story' : (isset($catalog['word-search']) ? '#word-search' : '') }}" class="sp-zone sp-zone--reading">
                    <div class="sp-zone-art"@if($worldReading) style="background-image:url('{{ asset($worldReading) }}')"@endif></div>
                    <div class="sp-zone-info">
                        <strong>Bosque de las Palabras</strong>
                        <span>Lee, descubre y aprende</span>
                    </div>
                </a>
            </div>
        </section>
        @endif

        <!-- JUEGOS ILUSTRADOS -->
        <section class="sp-card sp-card--games">
            @if ($ageGroup !== 'infantil' && \App\Models\EducationalGameAttempt::available())
            <div class="sp-world-strips" aria-hidden="true">
                @if ($worldAttention) <div class="sp-world-strip" style="background-image:url('{{ asset($worldAttention) }}')"></div> @endif
                @if ($worldMemory)    <div class="sp-world-strip" style="background-image:url('{{ asset($worldMemory) }}')"></div>    @endif
                @if ($worldReading)   <div class="sp-world-strip" style="background-image:url('{{ asset($worldReading) }}')"></div>   @endif
            </div>
            @endif
            <h2>{{ $ageGroup === 'infantil' ? 'Todas las actividades' : ($ageGroup === 'adolescente' ? 'Mis áreas de práctica' : 'Misiones y actividades') }}</h2>
            <div class="sp-activity-grid">
                @if (\App\Models\EducationalGameAttempt::available())
                    <a href="{{ route('student.games.index', $profile) }}" class="sp-activity-item sp-activity-item--featured">
                        <span class="sp-activity-icon" aria-hidden="true">🗺</span>
                        <span>Juegos por niveles</span>
                    </a>
                    @foreach ($catalog as $code => $activity)
                        @php $coverSrc = isset($gameCoverPaths[$code]) && $gameCoverPaths[$code] ? asset($gameCoverPaths[$code]) : null; @endphp
                        <a href="{{ route('student.games.index', $profile) }}#{{ $code }}" class="sp-activity-item {{ $coverSrc ? 'sp-activity-item--cover' : '' }}">
                            @if ($coverSrc)
                                <img src="{{ $coverSrc }}" alt="" aria-hidden="true" class="sp-activity-cover">
                            @endif
                            <span>{{ $activity['area'] }}</span>
                        </a>
                    @endforeach
                @else
                    <a href="{{ route('child-profiles.activities.attention', $profile) }}" class="sp-activity-item">
                        <span>Atención</span>
                    </a>
                    <a href="{{ route('child-profiles.activities.memory', $profile) }}" class="sp-activity-item">
                        <span>Memoria</span>
                    </a>
                    <a href="{{ route('child-profiles.activities.reading', $profile) }}" class="sp-activity-item">
                        <span>Lectura</span>
                    </a>
                @endif
            </div>
            @if (\App\Models\EducationalGameAttempt::available())
                <details class="sp-classic">
                    <summary>Prácticas clásicas</summary>
                    <p>Estas actividades también guardan resultados. El avance por niveles se consigue en los mapas.</p>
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

        <!-- TAREAS Y CUESTIONARIOS -->
        @if ($activitiesAvailable || $questionnairesAvailable)
        <section class="sp-card sp-card--tasks">
            <h2>Tareas asignadas</h2>
            <div class="sp-activity-grid">
                @if ($activitiesAvailable)
                    <a href="{{ route('activity-assignments.index', $profile) }}" class="sp-activity-item sp-activity-item--assigned">
                        <span>Actividades asignadas ({{ $pendingActivities }} pendientes)</span>
                        @if ($pendingActivities > 0)<span class="sp-badge">{{ $pendingActivities }}</span>@endif
                    </a>
                @endif
                @if ($questionnairesAvailable)
                    <a href="{{ route('assigned-questionnaires.index', $profile) }}" class="sp-activity-item sp-activity-item--assigned">
                        <span>Cuestionarios asignados ({{ $pendingQuestionnaires }} pendientes)</span>
                        @if ($pendingQuestionnaires > 0)<span class="sp-badge">{{ $pendingQuestionnaires }}</span>@endif
                    </a>
                @endif
            </div>
        </section>
        @endif

        <!-- ACHIEVEMENTS -->
        <section class="sp-card sp-card--achievements">
            <h2>{{ $ageGroup === 'infantil' ? 'Mis logros' : ($ageGroup === 'adolescente' ? 'Seguimiento semanal' : 'Logros y misiones') }}</h2>
            <p class="sp-completion">{{ (int) $completed->total }} actividades completadas.</p>
            @if ($profile->routine_weekly_target)
                <p class="sp-routine">Rutina de {{ $catalog[$profile->routine_activity]['name'] ?? $profile->routine_activity }}: {{ $weekly }} de {{ $profile->routine_weekly_target }} sesiones esta semana.</p>
            @else
                <p class="sp-routine-empty">Todavía no hay una rutina semanal.</p>
            @endif
            <div class="sp-achievements">
                @forelse ($achievements as $label => $earned)
                    <span class="sp-achievement-badge">{{ $label }}</span>
                @empty
                    <p>Completa una actividad para conseguir tu primer logro.</p>
                @endforelse
            </div>
        </section>

        <!-- MÁS OPCIONES (historial + cuenta) -->
        <details class="sp-mas-wrap">
            <summary>Más opciones</summary>
            <div class="sp-mas-inner">

        <!-- HISTORY -->
        <section class="sp-card sp-card--history" style="margin:0">
            <h2>Mi recorrido</h2>
            <p class="sp-progress-link"><a href="{{ route('child-profiles.progress', $profile) }}">Consultar seguimiento y filtros</a></p>
            <ul class="sp-history">
                @forelse ($history as $result)
                    <li>
                        <span class="sp-history-date">{{ $result->created_at?->format('d/m/Y') }}</span>
                        <span class="sp-history-name">{{ $catalog[$result->activity_code]['name'] ?? $result->activity_code }}</span>
                        <span class="sp-history-score">{{ $result->correct_answers }} aciertos</span>
                        <span class="sp-history-status {{ $result->completed ? 'sp-history-status--done' : '' }}">{{ $result->completed ? 'Completada' : 'Intento' }}</span>
                    </li>
                @empty
                    <li>Todavía no hay actividades registradas.</li>
                @endforelse
            </ul>
            @include('partials.family-pagination', ['pages' => $history])
        </section>

        <!-- PREFERENCES -->
        @if ($preferencesAvailable)
        <section class="sp-card sp-card--preferences" id="personalización" style="margin:0">
            <h2>Personalización</h2>
            @if (session('success')) <p role="status">{{ session('success') }}</p> @endif
            <form method="POST" action="{{ $supervised ? route('student.preferences') : route('student.own.preferences', $profile) }}">
                @csrf
                @method('PUT')
                @if ($rewards)
                    <div class="sp-field">
                        <label for="student-display-name">Nombre visible o apodo</label>
                        <input id="student-display-name" name="student_display_name" type="text" maxlength="32"
                            value="{{ old('student_display_name', $rewards['display_name']) }}" aria-describedby="student-display-name-help">
                        <small id="student-display-name-help">Solo se muestra en este panel. Deja el campo vacío para usar el nombre del perfil.</small>
                        @error('student_display_name')<p class="sp-error" role="alert">{{ $message }}</p>@enderror
                    </div>
                @endif
                <div class="sp-field">
                    <fieldset>
                        <legend>Avatar</legend>
                        @foreach (\App\Services\StudentExperience::AVATAR_COLLECTIONS as $group => $keys)
                            <fieldset style="border:none;padding:0;margin:0 0 .75rem">
                                <legend style="font-size:.8rem;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.06em;margin-bottom:.4rem">{{ $group }}</legend>
                                <div class="sp-avatar-cards">
                                    @foreach ($keys as $key)
                                        <div class="sp-avatar-card">
                                            <input type="radio" name="student_avatar" value="{{ $key }}" id="av-{{ $key }}"
                                                @checked(old('student_avatar', $profile->student_avatar ?? 'fox') === $key) required>
                                            <label for="av-{{ $key }}">
                                                @php $thumbSrc = $thumbFor($key); @endphp
                                                @if ($thumbSrc)
                                                    <img src="{{ $thumbSrc }}" alt="" width="56" height="56" style="border-radius:.5rem;object-fit:cover;width:56px;height:56px">
                                                @else
                                                    <x-student-avatar :type="$key" size="56" />
                                                @endif
                                                <span>{{ $avatars[$key] }}</span>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            </fieldset>
                        @endforeach
                    </fieldset>
                    @error('student_avatar') <p class="sp-error" role="alert">{{ $message }}</p> @enderror
                </div>
                <div class="sp-field">
                    <label for="student-display">Presentación</label>
                    <select id="student-display" name="student_display" required>
                        @foreach (\App\Services\StudentExperience::DISPLAYS as $key => $label)
                            <option value="{{ $key }}" @selected(old('student_display', $display) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('student_display') <p class="sp-error" role="alert">{{ $message }}</p> @enderror
                </div>
                <button class="sp-btn sp-btn--secondary">Guardar preferencias</button>
            </form>
        </section>
        @endif

            </div><!-- /sp-mas-inner -->
        </details><!-- /sp-mas-wrap -->

        <!-- RECOMPENSAS (tienda / vestuarios) -->
        @if ($rewards)
            @include('partials.student-rewards')
        @endif

        <!-- LEAVE / ACCOUNT -->
        @if ($supervised)
        <section class="sp-card sp-card--leave" id="salir">
            <h2>Volver al panel familiar</h2>
            <p>Esta acción requiere la contraseña del tutor.</p>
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
        @elseif ($profile)
        <section class="sp-card sp-card--account">
            <h2>Mi cuenta y permisos</h2>
            <div class="sp-account-links">
                <a href="{{ route('child-profiles.professionals', $profile) }}">Gestionar mis consentimientos</a>
                <a href="{{ route('child-profiles.routine', $profile) }}">Organizar mi rutina</a>
                <a href="{{ route('dashboard') }}">Volver al panel de cuenta</a>
            </div>
        </section>
        @endif

    </main>

    @else

    <div class="sp-empty">
        <p>El perfil seleccionado ya no está disponible.</p>
        <a href="{{ route('student.exit') }}" class="sp-btn sp-btn--secondary">Salir con contraseña</a>
    </div>

    @endif

    @if ($supervised)
    <dialog class="sp-exit-dialog" id="sp-exit-dialog" aria-labelledby="sp-exit-dialog-title">
        <div class="sp-exit-dialog-inner">
            <div class="sp-exit-dialog-head">
                @php $foxyExitImg = \App\Services\LuminaAssets::path('foxy', 'book'); @endphp
                @if ($foxyExitImg)
                    <img src="{{ asset($foxyExitImg) }}" alt="" width="40" height="40" style="object-fit:contain;border-radius:50%;background:var(--amber-soft);flex-shrink:0">
                @endif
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
                    @error('password')
                        <p class="sp-error" id="exit-modal-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <div class="sp-exit-dialog-actions">
                    <button type="submit" class="sp-btn sp-btn--leave">Volver al panel familiar</button>
                    <button type="button" class="sp-btn sp-btn--secondary" data-close-modal>Cancelar</button>
                </div>
            </form>
        </div>
    </dialog>
    @endif

    @include('partials.foxy-widget')

    <script>
    (function () {
        // ── HAMBURGER ──────────────────────────────────────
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

        // ── THEME TOGGLE ───────────────────────────────────
        luminaTheme.bindToggle('sp-theme-toggle');

        // ── EXIT MODAL ─────────────────────────────────────
        var exitDialog = document.getElementById('sp-exit-dialog');
        if (exitDialog && typeof exitDialog.showModal === 'function') {
            document.querySelectorAll('[data-exit-modal]').forEach(function (btn) {
                btn.addEventListener('click', function () { exitDialog.showModal(); });
            });
            var closeBtn = exitDialog.querySelector('[data-close-modal]');
            if (closeBtn) closeBtn.addEventListener('click', function () { exitDialog.close(); });
            exitDialog.addEventListener('click', function (e) {
                if (e.target === exitDialog) exitDialog.close();
            });
            @if ($errors->has('password'))
            exitDialog.showModal();
            @endif
            // Progressive enhancement: hide bottom leave section when modal is available
            var salirSection = document.getElementById('salir');
            if (salirSection) salirSection.setAttribute('hidden', '');
        }
    })();
    </script>
</body>
</html>
