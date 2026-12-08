@php
    $stage = $profile ? \App\Services\StudentExperience::STAGES[$profile->ageGroup()] : null;
    $display = $profile?->student_display ?? 'default';
    $avatars = \App\Services\StudentExperience::AVATARS;
    $ageGroup = $profile?->ageGroup() ?? 'preadolescente';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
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
            --accent-dark:  #b87d2f;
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
        }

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
            max-width: 900px;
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
            max-width: 900px;
            margin: 0 auto;
            padding: 1.5rem 1.25rem 3rem;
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

        .sp-field select, .sp-field input[type="password"] {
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
            padding: 1.5rem 1rem 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .sp-zone--attention .sp-zone-art { background: linear-gradient(135deg, #fff3c4 0%, #ffd97d 100%); }
        .sp-zone--memory .sp-zone-art { background: linear-gradient(135deg, #c8f0e3 0%, #9fd6c5 100%); }
        .sp-zone--reading .sp-zone-art { background: linear-gradient(135deg, #d4e8ff 0%, #aacef5 100%); }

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

        @media (prefers-reduced-motion: reduce) {
            * { transition: none !important; animation: none !important; }
        }
    </style>
</head>
<body data-stage="{{ $ageGroup }}" data-display="{{ $display }}"
    data-stage-theme="{{ \App\Services\StudentExperience::STAGE_THEMES[$ageGroup] }}"
    data-student-theme="{{ $rewards['theme'] ?? 'system' }}" data-student-palette="{{ $rewards['equipped']['palette'] ?? '' }}"
    data-student-frame="{{ $rewards['equipped']['frame'] ?? '' }}">
<style>
    [data-student-theme="night"] { color-scheme:dark; background:#172522; }
    [data-student-theme="night"] .sp-card { background:#243a33; color:#fff; }
    [data-student-theme="night"] .sp-card :is(h2,h3,p,a,label,li,small) { color:#fff; }
    @media (prefers-color-scheme:dark) {
        [data-student-theme="system"] { color-scheme:dark; }
    }
    [data-student-palette="bosque"] .sp-main { background:#dcefe4; border-radius:1rem; }
    [data-student-palette="cielo"] .sp-main { background:#def0ff; border-radius:1rem; }
    [data-student-frame="marco-dorado"] .sp-avatar { outline:4px solid #d99a45; }
    .sp-avatar-picker { display:flex; gap:.5rem; flex-wrap:wrap; margin-block:.5rem; }
    .sp-avatar-picker label { display:flex; align-items:center; gap:.25rem; padding:.3rem; }
    .sp-card--rewards form { display:grid; gap:.5rem; }
</style>

    <!-- TOPBAR -->
    <header class="sp-topbar">
        <span class="sp-brand">Lúmina</span>

        @if ($profile)
        <nav class="sp-nav" aria-label="Navegación del estudiante">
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
        </nav>
        @endif

        <div class="sp-topbar-end">
            @if ($supervised)
                <span class="sp-supervised-badge">Modo supervisado</span>
                <a href="#salir" class="sp-exit-link">Salir ↓</a>
            @elseif ($profile)
                <a href="{{ route('dashboard') }}" class="sp-back-link">← Volver</a>
            @endif
        </div>
    </header>

    @if ($profile)

    <!-- HERO -->
    <section class="sp-hero">
        <div class="sp-avatar">
            <x-student-avatar :type="($rewards['equipped']['avatar'] ?? null) === 'ilustracion-lunar' ? 'lunar' : ($profile->student_avatar ?? 'fox')" size="96" />
        </div>

        <div class="sp-hero-info">
            <p class="sp-stage">{{ $stage[0] ?? 'Exploradores' }}</p>
            <h1>{{ $profile->name }}</h1>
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
                    @php($rewardProgress = min($rewards['next_cost'], $rewards['balance']))
                    <div class="sp-xp-track" role="progressbar" aria-label="Saldo para el próximo canje"
                         aria-valuemin="0" aria-valuemax="{{ $rewards['next_cost'] }}" aria-valuenow="{{ $rewardProgress }}">
                        <div class="sp-xp-fill" style="width: {{ 100 * $rewardProgress / $rewards['next_cost'] }}%"></div>
                    </div>
                @endif
                <span class="sp-xp-count">{{ $rewards['balance'] }} puntos</span>
            </div>
            @endif
        </div>

        <x-foxy :message="\App\Services\FoxyGuide::WELCOME[$profile->ageGroup()]" :guide="!$supervised" :accessory="$rewards['equipped']['foxy'] ?? null" />
        @if (isset($rewards['equipped']['badge']))<p>Insignia de exploración equipada</p>@endif
    </section>

    <!-- MAIN -->
    <main class="sp-main">
        @if ($rewards)
            @include('partials.student-rewards')
        @endif

        <!-- ZONE MAP (infantil) -->
        @if ($ageGroup === 'infantil' && \App\Models\EducationalGameAttempt::available())
        <section class="sp-card sp-card--activities">
            <h2>Elige tu mundo de aventuras</h2>
            <div class="sp-zone-grid">
                <a href="{{ route('student.games.index', $profile) }}{{ isset($catalog['attention-dogs']) ? '#attention-dogs' : (isset($catalog['spot-differences']) ? '#spot-differences' : '') }}" class="sp-zone sp-zone--attention">
                    <div class="sp-zone-art">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 80 64" width="96" height="76" aria-hidden="true">
                            <ellipse cx="40" cy="54" rx="30" ry="6" fill="#D99A45" opacity=".15"/>
                            <circle cx="40" cy="36" r="16" fill="none" stroke="#D99A45" stroke-width="3.5"/>
                            <line x1="52" y1="48" x2="62" y2="58" stroke="#b87d2f" stroke-width="4" stroke-linecap="round"/>
                            <circle cx="40" cy="36" r="5" fill="#D99A45"/>
                            <path d="M22 20 Q28 12 34 20" fill="none" stroke="#D99A45" stroke-width="2" opacity=".6"/>
                            <path d="M46 15 Q54 10 56 20" fill="none" stroke="#D99A45" stroke-width="2" opacity=".6"/>
                        </svg>
                    </div>
                    <div class="sp-zone-info">
                        <strong>Jardín de la Atención</strong>
                        <span>Busca, compara y descubre</span>
                    </div>
                </a>
                <a href="{{ route('student.games.index', $profile) }}{{ isset($catalog['memory-pairs']) ? '#memory-pairs' : '' }}" class="sp-zone sp-zone--memory">
                    <div class="sp-zone-art">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 80 64" width="96" height="76" aria-hidden="true">
                            <ellipse cx="40" cy="58" rx="28" ry="5" fill="#176B5B" opacity=".15"/>
                            <rect x="14" y="28" width="20" height="28" rx="4" fill="#176B5B" opacity=".25"/>
                            <rect x="22" y="20" width="20" height="28" rx="4" fill="#176B5B" opacity=".5"/>
                            <rect x="30" y="12" width="20" height="28" rx="4" fill="#176B5B" opacity=".85"/>
                            <circle cx="40" cy="21" r="6" fill="#D99A45"/>
                            <text x="40" y="24.5" text-anchor="middle" font-size="8" font-weight="800" fill="#fff" font-family="sans-serif">?</text>
                        </svg>
                    </div>
                    <div class="sp-zone-info">
                        <strong>Torre de los Recuerdos</strong>
                        <span>Empareja y memoriza</span>
                    </div>
                </a>
                <a href="{{ route('student.games.index', $profile) }}{{ isset($catalog['reading-story']) ? '#reading-story' : (isset($catalog['word-search']) ? '#word-search' : '') }}" class="sp-zone sp-zone--reading">
                    <div class="sp-zone-art">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 80 64" width="96" height="76" aria-hidden="true">
                            <ellipse cx="40" cy="58" rx="28" ry="5" fill="#4a7cb5" opacity=".15"/>
                            <path d="M14 52 Q22 28 32 40 Q42 10 52 40 Q62 28 68 52" fill="#4a7cb5" opacity=".1" stroke="#4a7cb5" stroke-width="1.5"/>
                            <rect x="26" y="22" width="28" height="34" rx="3" fill="#4a7cb5" opacity=".75"/>
                            <rect x="26" y="22" width="4" height="34" rx="1.5" fill="#345e8f"/>
                            <line x1="34" y1="30" x2="50" y2="30" stroke="#fff" stroke-width="1.8" opacity=".9"/>
                            <line x1="34" y1="37" x2="50" y2="37" stroke="#fff" stroke-width="1.8" opacity=".9"/>
                            <line x1="34" y1="44" x2="45" y2="44" stroke="#fff" stroke-width="1.8" opacity=".9"/>
                        </svg>
                    </div>
                    <div class="sp-zone-info">
                        <strong>Bosque de las Palabras</strong>
                        <span>Lee, descubre y aprende</span>
                    </div>
                </a>
            </div>
        </section>
        @endif

        <!-- ACTIVITIES -->
        <section class="sp-card sp-card--activities">
            <h2>{{ $ageGroup === 'infantil' ? 'Todas las actividades' : ($ageGroup === 'adolescente' ? 'Mis áreas de práctica' : 'Misiones y actividades') }}</h2>
            <div class="sp-activity-grid">
                @if (\App\Models\EducationalGameAttempt::available())
                    <p>Sugerencias para {{ strtolower($stageTitle ?? \App\Services\StudentExperience::STAGES[$ageGroup][0]) }}.
                        @foreach (\App\Services\StudentExperience::FEATURED_GAMES[$ageGroup] as $featuredGame)
                            <a href="{{ route('student.games.index', $profile) }}#{{ $featuredGame }}">{{ $catalog[$featuredGame]['area'] }}</a>
                        @endforeach
                    </p>
                    <a href="{{ route('student.games.index', $profile) }}" class="sp-activity-item sp-activity-item--featured">
                        <span class="sp-activity-icon">🗺</span>
                        <span>Juegos por niveles</span>
                    </a>
                    @foreach ($catalog as $code => $activity)
                        <a href="{{ route('student.games.index', $profile) }}#{{ $code }}" class="sp-activity-item">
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

        <!-- HISTORY -->
        <section class="sp-card sp-card--history">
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
        <section class="sp-card sp-card--preferences">
            <h2>Personalización</h2>
            @if (session('success')) <p role="status">{{ session('success') }}</p> @endif
            <form method="POST" action="{{ $supervised ? route('student.preferences') : route('student.own.preferences', $profile) }}">
                @csrf
                @method('PUT')
                <div class="sp-field">
                    <fieldset>
                        <legend>Avatar</legend>
                        @foreach (\App\Services\StudentExperience::AVATAR_COLLECTIONS as $group => $keys)
                            <fieldset>
                                <legend>{{ $group }}</legend>
                                <div class="sp-avatar-picker">
                                    @foreach ($keys as $key)
                                        <label><input type="radio" name="student_avatar" value="{{ $key }}"
                                            @checked(old('student_avatar', $profile->student_avatar ?? 'fox') === $key) required>
                                            <x-student-avatar :type="$key" size="34" /> {{ $avatars[$key] }}
                                        </label>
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

    @include('partials.foxy-widget')
</body>
</html>
