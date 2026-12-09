<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel del tutor | Lúmina</title>
    @include('partials.color-mode')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:opsz,wght@6..12,400;6..12,600;6..12,700;6..12,800;6..12,900&display=swap" rel="stylesheet">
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
            --border-soft:  #E8EDE5;
            --bg:           #F7F6F0;
            --shadow-sm:    0 2px 8px rgba(23,37,34,.08);
            --shadow-md:    0 8px 28px rgba(23,37,34,.1);
            --ease:         cubic-bezier(.25,.46,.45,.94);
            --spring:       cubic-bezier(.34,1.56,.64,1);
        }

        [data-color-mode=dark] { color-scheme: dark; --bg:#172522; --ink:#f7f6f0; --muted:#a8c5ba; --white:#1d3330; --border:#3d5c50; --border-soft:#2d4a3d; }
        [data-color-mode=dark] .topbar { background: rgba(23,37,34,.96); border-color: #3d5c50; }
        [data-color-mode=dark] :is(.panel-card,.stat-card,.activity-item,.side-card) { background: #1d3330; border-color: #3d5c50; }
        [data-color-mode=dark] .btn-nav-out, [data-color-mode=dark] .btn-nav-logout { background: #1d3330; border-color: #3d5c50; color: var(--ink); }
        [data-color-mode=dark] .stat-icon--profiles { background: #1a4a3a; }
        [data-color-mode=dark] .stat-icon--acts { background: #3a2800; }
        [data-color-mode=dark] .stat-icon--areas { background: #1e2a4a; }
        [data-color-mode=dark] .stage-desc { background: rgba(255,255,255,.07); color: #c0cfc6; }
        [data-color-mode=dark] .btn-secondary { background: #1d3330; border-color: #3d5c50; color: var(--ink); }
        [data-color-mode=dark] .btn-secondary:hover { border-color: var(--pine); color: var(--pine-light); }
        [data-color-mode=dark] .btn-add-profile { border-color: #3d5c50; color: var(--muted); }
        [data-color-mode=dark] .btn-add-profile:hover { background: #1d3330; }
        [data-color-mode=dark] .empty-state { border-color: #3d5c50; }
        [data-color-mode=dark] .alert-success { background: #1a3028; border-color: #2e5c48; color: #7ecbab; }
        [data-color-mode=dark] .game-card { background: #1d3330; border-color: #3d5c50; }
        [data-color-mode=dark] .game-card:hover { border-color: var(--pine); }
        @media (prefers-color-scheme:dark) { [data-color-mode=light] { color-scheme: light; } }

        *, *::before, *::after { box-sizing: border-box; }

        body {
            margin: 0; background: var(--bg); color: var(--ink);
            font-family: 'Nunito Sans', 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        h1,h2,h3,h4 { margin-top: 0; }
        p { margin-top: 0; }
        a { color: inherit; text-decoration: none; }

        /* ─── TOPBAR ─── */
        .topbar {
            position: sticky; top: 0; z-index: 50;
            border-bottom: 1px solid rgba(215,222,212,.9);
            background: rgba(247,246,240,.94);
            backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px);
        }

        .nav, .container {
            width: min(1160px, calc(100% - 32px)); margin: 0 auto;
        }

        .nav {
            display: flex; align-items: center; justify-content: space-between;
            gap: 20px; min-height: 68px;
        }

        .brand {
            display: inline-flex; align-items: center; gap: 10px;
            font-size: 1.15rem; font-weight: 800; letter-spacing: -.04em;
            color: var(--ink); flex-shrink: 0;
        }
        .brand-mark {
            width: 34px; height: 34px; border-radius: 10px;
            background: var(--pine); display: grid; place-items: center; color: white;
            transition: transform .2s var(--spring);
        }
        .brand:hover .brand-mark { transform: rotate(-6deg) scale(1.08); }

        .nav-links {
            display: flex; align-items: center; gap: 2px;
        }
        .nav-link {
            padding: 8px 12px; border-radius: 9px; color: var(--muted);
            font-size: .88rem; font-weight: 600; transition: all .18s var(--ease);
        }
        .nav-link:hover { color: var(--pine-dark); background: rgba(23,107,91,.09); }

        .nav-actions { display: flex; align-items: center; gap: 8px; }

        .btn-nav-out {
            padding: 8px 14px; border-radius: 9px;
            border: 1px solid var(--border); background: white;
            color: var(--ink); font-size: .87rem; font-weight: 600;
            transition: all .18s var(--ease);
        }
        .btn-nav-out:hover { border-color: var(--pine); color: var(--pine-dark); }

        .btn-nav-cta {
            padding: 9px 16px; border-radius: 9px;
            background: var(--pine); color: white;
            font-size: .88rem; font-weight: 700;
            transition: all .18s var(--ease); display: inline-flex; align-items: center;
        }
        .btn-nav-cta:hover { background: var(--pine-dark); transform: translateY(-1px); }

        .btn-nav-logout {
            padding: 8px 13px; border-radius: 9px; border: 1px solid var(--border);
            background: white; color: var(--muted); font-size: .87rem; font-weight: 600;
            cursor: pointer; font-family: inherit; transition: all .18s;
        }
        .btn-nav-logout:hover { border-color: var(--pine); color: var(--pine-dark); }
        .logout-form { margin: 0; }

        /* ─── CONTAINER ─── */
        .container { padding: 36px 0 64px; }

        /* ─── ALERT ─── */
        .alert-success {
            margin-bottom: 24px; padding: 15px 18px;
            border: 1px solid #9ed8b8; border-radius: 13px;
            color: #146c43; background: #e9f8f0; font-weight: 600;
        }

        /* ─── WELCOME ─── */
        .welcome {
            display: flex; align-items: flex-start; justify-content: space-between;
            gap: 24px; margin-bottom: 28px;
        }
        .welcome-eyebrow {
            font-size: .72rem; font-weight: 800; color: var(--pine);
            letter-spacing: .07em; text-transform: uppercase; margin-bottom: 7px;
        }
        .welcome h1 {
            font-size: clamp(1.9rem,4vw,2.8rem); font-weight: 850;
            letter-spacing: -.04em; margin-bottom: 8px;
        }
        .welcome-desc { color: var(--muted); line-height: 1.65; margin: 0; max-width: 580px; }

        .session-badge {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 9px 14px; border-radius: 999px; white-space: nowrap; flex-shrink: 0;
            background: var(--pine-light); color: var(--pine-dark);
            font-size: .82rem; font-weight: 800;
        }
        .session-badge-dot {
            width: 8px; height: 8px; border-radius: 50%; background: var(--pine);
            animation: pulse-badge 2.4s ease-in-out infinite;
        }
        @keyframes pulse-badge { 0%,100% { opacity: 1; } 50% { opacity: .4; } }

        /* ─── STATS ─── */
        .stats-grid {
            display: grid; grid-template-columns: repeat(3,1fr); gap: 16px;
            margin-bottom: 28px;
        }
        .stat-card {
            padding: 20px 22px; border-radius: 16px;
            border: 1px solid var(--border-soft); background: white;
            box-shadow: var(--shadow-sm);
            display: flex; align-items: center; gap: 16px;
        }
        .stat-icon {
            width: 46px; height: 46px; border-radius: 13px;
            display: grid; place-items: center; font-size: 1.3rem; flex-shrink: 0;
        }
        .stat-icon--profiles { background: var(--pine-light); }
        .stat-icon--acts { background: #fff4e0; }
        .stat-icon--areas { background: #EEF2FF; }
        .stat-label { display: block; color: var(--muted); font-size: .82rem; margin-bottom: 4px; }
        .stat-value { font-size: 1.55rem; font-weight: 850; letter-spacing: -.03em; line-height: 1; }
        .stat-value--small { font-size: 1rem; font-weight: 750; letter-spacing: -.01em; }

        /* ─── CONTENT GRID ─── */
        .content-grid {
            display: grid; grid-template-columns: 1fr; gap: 22px;
        }

        /* ─── PANEL CARD ─── */
        .panel-card {
            padding: 26px; border-radius: 20px;
            border: 1px solid var(--border-soft); background: white;
            box-shadow: var(--shadow-sm);
        }
        .panel-card-title {
            font-size: 1.15rem; font-weight: 800; margin-bottom: 5px;
        }
        .panel-card-desc {
            color: var(--muted); font-size: .88rem; line-height: 1.6; margin-bottom: 22px;
        }

        /* ─── ACTIVITY ITEM ─── */
        .activity-item {
            display: flex; align-items: center; justify-content: space-between;
            gap: 16px; padding: 16px; border-radius: 13px;
            border: 1px solid var(--border-soft); background: #FAFAF8;
            margin-bottom: 10px; transition: all .2s var(--ease);
        }
        .activity-item:hover { border-color: var(--pine); box-shadow: var(--shadow-sm); }
        .activity-item:last-of-type { margin-bottom: 0; }

        .activity-info { display: flex; align-items: center; gap: 13px; min-width: 0; }

        .act-icon {
            width: 44px; height: 44px; border-radius: 12px;
            display: grid; place-items: center; font-size: 1.3rem; flex-shrink: 0;
        }
        .act-icon--att { background: linear-gradient(135deg,#e0f2ed,#c5e8dc); }
        .act-icon--mem { background: linear-gradient(135deg,#fef3e2,#fce0ad); }
        .act-icon--read { background: linear-gradient(135deg,#EEF2FF,#DDE6FF); }

        .activity-name { font-size: .95rem; font-weight: 700; margin-bottom: 2px; }
        .activity-meta { color: var(--muted); font-size: .82rem; }

        .btn-action {
            display: inline-flex; align-items: center;
            padding: 9px 15px; border-radius: 9px;
            background: var(--pine); color: white;
            font-size: .84rem; font-weight: 700; white-space: nowrap; flex-shrink: 0;
            transition: all .18s var(--ease);
        }
        .btn-action:hover { background: var(--pine-dark); transform: translateY(-1px); }

        .next-hint {
            margin-top: 18px; padding: 15px 16px; border-radius: 12px;
            background: var(--amber-soft); color: #7a4d0a;
            font-size: .87rem; line-height: 1.55;
            border-left: 3px solid var(--amber);
        }

        /* ─── PROFILES LIST ─── */
        .profiles-list { display: grid; gap: 16px; margin-bottom: 20px; }

        .profile-card {
            --sc: #176B5B;
            --sd: #105446;
            --ss: #e6f4ef;
            position: relative; overflow: hidden; padding: 20px;
            border: 1px solid var(--sc); border-radius: 18px;
            background: linear-gradient(135deg, var(--ss), #fff 70%);
            transition: all .22s var(--ease);
        }
        .profile-card:hover { transform: translateY(-2px); box-shadow: var(--shadow-md); }

        .profile-card::before {
            content: ''; position: absolute; top: 0; left: 0; width: 5px; height: 100%;
            background: var(--sc);
        }

        .profile-card--infantil  { --sc: #E97C2F; --sd: #9A4D0B; --ss: #FFF4DF; }
        .profile-card--preadolescente { --sc: #176B5B; --sd: #105446; --ss: #e6f4ef; }
        .profile-card--adolescente { --sc: #2563EB; --sd: #1E4FC2; --ss: #EEF2FF; }

        .profile-header {
            display: flex; align-items: flex-start;
            justify-content: space-between; gap: 14px; margin-bottom: 14px;
        }
        .profile-identity { display: flex; align-items: center; gap: 12px; }

        .profile-avatar {
            width: 46px; height: 46px; border-radius: 14px; flex-shrink: 0;
            background: var(--ss); display: grid; place-items: center; font-size: 1.4rem;
            border: 1px solid rgba(0,0,0,.06);
        }

        .profile-name { display: block; font-size: 1rem; font-weight: 800; margin-bottom: 3px; }
        .profile-age  { color: var(--muted); font-size: .84rem; }

        .stage-badge {
            display: inline-flex; padding: 6px 10px; border-radius: 999px;
            color: var(--sd); background: var(--ss);
            font-size: .74rem; font-weight: 800; white-space: nowrap; flex-shrink: 0;
            border: 1px solid rgba(0,0,0,.07);
        }

        .stage-desc {
            margin: 0 0 16px; padding: 10px 12px; border-radius: 11px;
            color: var(--sd); background: rgba(255,255,255,.65);
            font-size: .84rem; line-height: 1.5;
        }

        /* Profile actions grid */
        .profile-actions {
            display: grid; grid-template-columns: repeat(2, minmax(0,1fr));
            gap: 8px; margin-top: 2px;
        }

        .profile-actions a,
        .profile-actions button {
            display: inline-flex; width: 100%; min-height: 40px;
            padding: 9px 10px; align-items: center; justify-content: center;
            border-radius: 10px; font-size: .82rem; font-weight: 700;
            line-height: 1.25; text-align: center; cursor: pointer;
            font-family: inherit; transition: all .2s var(--ease);
        }
        .profile-actions a:hover, .profile-actions button:hover { transform: translateY(-1px); }

        .btn-enter {
            grid-column: 1 / -1;
            border: none; color: white; background: var(--sc);
            font-size: .95rem; font-weight: 800; min-height: 48px;
            border-radius: 12px; letter-spacing: -.01em;
            box-shadow: 0 3px 12px rgba(0,0,0,.18);
        }
        .btn-enter:hover { background: var(--sd); transform: translateY(-2px); box-shadow: 0 6px 20px rgba(0,0,0,.2); }

        .btn-primary {
            border: 1px solid var(--sc); color: white; background: var(--sc);
        }
        .btn-primary:hover { border-color: var(--sd); background: var(--sd); }
        .profile-card--infantil :is(.btn-enter, .btn-primary) { background: var(--sd); border-color: var(--sd); }

        .btn-secondary {
            border: 1px solid var(--border); color: var(--ink); background: white;
        }
        .btn-secondary:hover { border-color: var(--sc); color: var(--sd); }

        .btn-danger {
            grid-column: 1 / -1;
            border: 1px solid #f1aaa5; color: #b42318; background: #fff1f0;
        }
        .btn-danger:hover { border-color: #b42318; color: white; background: #b42318; }

        .pending-badge {
            display: inline-block; margin-left: 5px; padding: 1px 6px;
            border-radius: 999px; background: var(--sc); color: white; font-size: .7rem;
        }

        /* Empty & CTA */
        .empty-state {
            padding: 20px; border: 2px dashed var(--border); border-radius: 14px;
            color: var(--muted); text-align: center; line-height: 1.6;
            margin-bottom: 20px;
        }

        .btn-add-profile {
            display: flex; width: 100%; align-items: center; justify-content: center; gap: 8px;
            padding: 13px 16px; border-radius: 13px;
            border: 2px dashed var(--border); background: transparent;
            color: var(--muted); font-size: .9rem; font-weight: 700;
            transition: all .2s var(--ease);
        }
        .btn-add-profile:hover {
            border-color: var(--pine); color: var(--pine-dark);
            background: var(--pine-light);
        }

        /* ─── NAV ICON BUTTONS ─── */
        .btn-nav-icon {
            display: inline-flex; align-items: center; justify-content: center;
            width: 38px; height: 38px; border-radius: 9px;
            border: 1px solid var(--border); background: white;
            color: var(--muted); transition: all .18s var(--ease); flex-shrink: 0;
            position: relative;
        }
        .btn-nav-icon:hover { border-color: var(--pine); color: var(--pine-dark); background: var(--pine-light); }
        [data-color-mode=dark] .btn-nav-icon { background: #1d3330; border-color: #3d5c50; }
        [data-color-mode=dark] .profile-card { background: #1d3330; border-color: #3d5c50; }
        [data-color-mode=dark] .profile-card--infantil  { --ss: #2a2010; }
        [data-color-mode=dark] .profile-card--preadolescente { --ss: #0d2a1f; }
        [data-color-mode=dark] .profile-card--adolescente { --ss: #1a1f30; }
        [data-color-mode=dark] .next-hint { background: rgba(217,154,69,.12); border-left-color: var(--amber); color: #e8c97b; }
        [data-color-mode=dark] .pending-badge { opacity: .9; }
        [data-color-mode=dark] .session-badge { background: rgba(23,107,91,.25); color: var(--pine-light); }

        /* ─── GAMES SECTION ─── */
        .games-section-title {
            font-size: 1.15rem; font-weight: 800; margin: 0 0 5px; color: var(--ink);
        }
        .games-section-desc {
            color: var(--muted); font-size: .88rem; margin: 0 0 20px; line-height: 1.6;
        }
        .games-grid {
            display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 12px;
        }
        .game-card {
            padding: 16px; border-radius: 14px; border: 1px solid var(--border-soft);
            background: white; transition: all .2s var(--ease); text-decoration: none; color: inherit;
        }
        .game-card:hover { border-color: var(--pine); transform: translateY(-2px); box-shadow: var(--shadow-sm); }
        .game-card-icon {
            width: 40px; height: 40px; border-radius: 11px;
            display: grid; place-items: center; font-size: 1.1rem;
            margin-bottom: 10px;
        }
        .game-card-name { font-size: .9rem; font-weight: 800; display: block; margin-bottom: 3px; }
        .game-card-meta { font-size: .78rem; color: var(--muted); }

        /* ─── FOCUS ─── */
        a:focus-visible, button:focus-visible {
            outline: 3px solid var(--pine); outline-offset: 3px; border-radius: 6px;
        }

        /* ─── RESPONSIVE ─── */
        @media (max-width: 900px) {
            .stats-grid { grid-template-columns: 1fr 1fr; }
        }
        @media (max-width: 640px) {
            .welcome { flex-direction: column; gap: 14px; }
            .stats-grid { grid-template-columns: 1fr; }
            .nav { flex-wrap: wrap; padding: 12px 0; gap: 10px; }
            .nav-links { display: none; }
        }
        @media (max-width: 480px) {
            .profile-actions { grid-template-columns: 1fr; }
            .btn-danger { grid-column: auto; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation: none !important; transition-duration: .01ms !important; }
        }
    </style>
</head>

<body>
<header class="topbar">
    <nav class="nav" aria-label="Navegación del tutor">
        @php $luminaLogo = \App\Services\LuminaAssets::path('lumina-logo', 'full'); @endphp
        <a class="brand" href="{{ route('dashboard') }}">
            <span class="brand-mark" aria-hidden="true">
                @if($luminaLogo)
                    <img src="{{ asset($luminaLogo) }}" alt="" width="28" height="28" style="width:100%;height:100%;object-fit:contain;border-radius:4px;display:block">
                @else
                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                        <circle cx="8" cy="4.5" r="2.5" fill="white" opacity=".95"/>
                        <path d="M2 13c0-3.3 2.7-6 6-6s6 2.7 6 6" stroke="white" stroke-width="1.6" stroke-linecap="round" fill="none" opacity=".8"/>
                    </svg>
                @endif
            </span>
            <span>Lúmina</span>
        </a>

        <div class="nav-links">
            <a class="nav-link" href="{{ route('inicio') }}">Inicio</a>
            <a class="nav-link" href="{{ route('foxy.show') }}">Foxy</a>
            <a class="nav-link" href="{{ route('account.security') }}">Seguridad</a>
        </div>

        <div class="nav-actions">
            @if (\App\Http\Controllers\EducationalMessagingController::available())
                <a class="btn-nav-icon" href="{{ route('educational-messages.index') }}" aria-label="Mensajes educativos" title="Mensajes educativos">
                    <svg width="17" height="17" viewBox="0 0 17 17" fill="none" aria-hidden="true"><path d="M2 3.5h13a1 1 0 0 1 1 1V12a1 1 0 0 1-1 1H2a1 1 0 0 1-1-1V4.5a1 1 0 0 1 1-1z" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/><path d="M1 4.5l6.5 4.8a1.5 1.5 0 0 0 1.8 0L16 4.5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
                </a>
            @endif
            <button type="button" id="dash-theme-btn" class="btn-nav-icon" aria-label="Cambiar tema de color" title="Cambiar tema">◑</button>
            <a class="btn-nav-out" href="{{ route('inicio') }}">Ir al inicio</a>
            <form class="logout-form" method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="btn-nav-logout" type="submit">Cerrar sesión</button>
            </form>
        </div>
    </nav>
</header>

<main class="container">
    @include('partials.consent-guard')
    <nav aria-label="Avisos del panel">
        @include('partials.inbox-link')
        @if (\App\Http\Controllers\EducationalMessagingController::available())
            <a href="{{ route('educational-messages.index') }}">Mensajes educativos</a>
        @endif
    </nav>

    @if (session('success'))
        <div class="alert-success" role="status">
            {{ session('success') }}
        </div>
    @endif

    <!-- Welcome -->
    <section class="welcome">
        <div>
            <p class="welcome-eyebrow">Panel del tutor</p>
            <h1>Hola, {{ auth()->user()->name }}</h1>
            <p class="welcome-desc">
                Desde aquí administras los perfiles, seleccionas actividades
                y revisas el progreso descriptivo de cada estudiante.
            </p>
        </div>
        <span class="session-badge" aria-live="polite">
            <span class="session-badge-dot" aria-hidden="true"></span>
            Sesión protegida
        </span>
    </section>

    <!-- Stats -->
    <section class="stats-grid" aria-label="Resumen del panel">
        <div class="stat-card">
            <div class="stat-icon stat-icon--profiles" aria-hidden="true">👤</div>
            <div>
                <span class="stat-label">Perfiles infantiles</span>
                <span class="stat-value">{{ $profiles->count() }}</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-icon--acts" aria-hidden="true">🎯</div>
            <div>
                <span class="stat-label">Actividades</span>
                <span class="stat-value">3</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-icon--areas" aria-hidden="true">📚</div>
            <div>
                <span class="stat-label">Áreas educativas</span>
                <span class="stat-value stat-value--small">Atención · Memoria · Lectura</span>
            </div>
        </div>
    </section>

    <div class="content-grid">
        <!-- MAIN: Profiles -->
        <section>
            <div class="panel-card">
                <h2 class="panel-card-title">Perfiles educativos</h2>
                <p class="panel-card-desc">
                    Selecciona un perfil para acceder a sus actividades, progreso y configuración.
                </p>

                @if ($profiles->isEmpty())
                    <div class="empty-state">
                        Todavía no tienes perfiles registrados.<br>
                        Crea el primero para comenzar.
                    </div>
                @else
                    <div class="profiles-list">
                        @foreach ($profiles as $profile)
                            @php
                                $profileIcon = match ($profile->ageGroup()) {
                                    'infantil'       => '🧸',
                                    'preadolescente' => '🎯',
                                    'adolescente'    => '🚀',
                                    default          => '🌟',
                                };
                            @endphp

                            <article class="profile-card profile-card--{{ $profile->ageGroup() }}">
                                <div class="profile-header">
                                    <div class="profile-identity">
                                        <span class="profile-avatar" aria-hidden="true">{{ $profileIcon }}</span>
                                        <div>
                                            <strong class="profile-name">{{ $profile->name }}</strong>
                                            <span class="profile-age">{{ $profile->age }} años</span>
                                        </div>
                                    </div>
                                    <span class="stage-badge">{{ $profile->ageGroupLabel() }}</span>
                                </div>

                                <p class="stage-desc">{{ $profile->ageGroupDescription() }}</p>

                                <div class="profile-actions">
                                    @if ($profile->autonomous_at)
                                        <a class="btn-enter" href="{{ route('student.own', $profile) }}">
                                            Ingresar al perfil →
                                        </a>
                                    @else
                                        <form method="POST" action="{{ route('student.start', $profile) }}" style="display:contents;">
                                            @csrf
                                            <button class="btn-enter" type="submit">Ingresar al perfil →</button>
                                        </form>
                                    @endif

                                    @if (\App\Models\EducationalGameAttempt::available())
                                        <a class="btn-primary" href="{{ route('student.games.index', $profile) }}#attention-dogs">🎯 Atención por niveles</a>
                                        <a class="btn-primary" href="{{ route('student.games.index', $profile) }}#memory-pairs">🧠 Memoria por niveles</a>
                                        <a class="btn-primary" href="{{ route('student.games.index', $profile) }}#reading-story">📖 Lectura por niveles</a>
                                    @else
                                        <a class="btn-primary" href="{{ route('child-profiles.activities.attention', $profile) }}">🎯 Atención</a>
                                        <a class="btn-primary" href="{{ route('child-profiles.activities.memory', $profile) }}">🧠 Memoria</a>
                                        <a class="btn-primary" href="{{ route('child-profiles.activities.reading', $profile) }}">📖 Lectura</a>
                                    @endif

                                    <a class="btn-secondary" href="{{ route('child-profiles.progress', $profile) }}">
                                        Ver progreso
                                    </a>

                                    @if ($questionnaireResponsesAvailable)
                                        <a class="btn-secondary" href="{{ route('assigned-questionnaires.index', $profile) }}">
                                            Cuestionarios asignados
                                            @if ($pendingQuestionnaires->get($profile->id, 0) > 0)
                                                <span class="pending-badge" aria-label="{{ $pendingQuestionnaires->get($profile->id) }} pendientes">
                                                    {{ $pendingQuestionnaires->get($profile->id) }}
                                                </span>
                                            @endif
                                        </a>
                                    @endif

                                    @if ($routinesAvailable)
                                        <a class="btn-secondary" href="{{ route('child-profiles.routine', $profile) }}">Rutina semanal</a>
                                    @endif

                                    @if ($activityAssignmentsAvailable)
                                        <a class="btn-secondary" href="{{ route('activity-assignments.index', $profile) }}">
                                            Actividades asignadas
                                            @if ($pendingActivities->get($profile->id, 0) > 0)
                                                <span class="pending-badge" aria-label="{{ $pendingActivities->get($profile->id) }} pendientes">
                                                    {{ $pendingActivities->get($profile->id) }}
                                                </span>
                                            @endif
                                        </a>
                                    @endif

                                    <a class="btn-secondary" href="{{ route('child-profiles.professionals', $profile) }}">Profesionales</a>
                                    <a class="btn-secondary" href="{{ route('child-profiles.edit', $profile) }}">Editar perfil</a>

                                    <a class="btn-danger" href="{{ route('child-profiles.delete', $profile) }}">Eliminar perfil</a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif

                <a class="btn-add-profile" href="{{ route('child-profiles.create') }}">
                    <span aria-hidden="true">+</span>
                    {{ $profiles->isEmpty() ? 'Crear primer perfil' : 'Crear otro perfil' }}
                </a>
            </div>
        </section>

    </div>

    @if (\App\Services\StudentAutonomy::available())
    <div class="panel-card" style="margin-top:0">
        <h2 class="panel-card-title">Configuración y privacidad</h2>
        <p class="panel-card-desc">Opciones avanzadas relacionadas con la gestión y privacidad de los perfiles.</p>
        <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:.5rem">
            <li>
                <a href="{{ route('student.autonomy') }}" style="display:inline-flex;align-items:center;gap:.45rem;font-size:.93rem;color:var(--pine-dark);font-weight:600;text-decoration:none;padding:.45rem .75rem;border-radius:8px;border:1.5px solid var(--pine-light);background:var(--pine-light);transition:background .15s">
                    <svg width="15" height="15" viewBox="0 0 15 15" fill="none" aria-hidden="true"><path d="M7.5 1.5a6 6 0 1 1 0 12 6 6 0 0 1 0-12Zm0 3v3.75l2.25 1.5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Solicitudes de autonomía a los 18 años
                </a>
            </li>
        </ul>
    </div>
    @endif

    @if (\App\Models\EducationalGameAttempt::available())
    <div class="panel-card" style="margin-top:0">
        <h2 class="games-section-title">Juegos educativos</h2>
        <p class="games-section-desc">Accede al mapa de niveles desde la tarjeta de cada estudiante. Los seis juegos cubren atención, memoria y comprensión lectora.</p>
        <div class="games-grid">
            <div class="game-card">
                <div class="game-card-icon act-icon--att">🎯</div>
                <span class="game-card-name">Perros de atención</span>
                <span class="game-card-meta">50 niveles · Atención</span>
            </div>
            <div class="game-card">
                <div class="game-card-icon act-icon--att">🔍</div>
                <span class="game-card-name">Diferencias</span>
                <span class="game-card-meta">50 niveles · Atención</span>
            </div>
            <div class="game-card">
                <div class="game-card-icon act-icon--mem">🧠</div>
                <span class="game-card-name">Pares de memoria</span>
                <span class="game-card-meta">50 niveles · Memoria</span>
            </div>
            <div class="game-card">
                <div class="game-card-icon act-icon--read">📖</div>
                <span class="game-card-name">Historia de lectura</span>
                <span class="game-card-meta">50 niveles · Lectura</span>
            </div>
            <div class="game-card">
                <div class="game-card-icon act-icon--read">🔤</div>
                <span class="game-card-name">Sopa de letras</span>
                <span class="game-card-meta">50 niveles · Lectura</span>
            </div>
            <div class="game-card">
                <div class="game-card-icon act-icon--read">💬</div>
                <span class="game-card-name">Adivina la palabra</span>
                <span class="game-card-meta">50 niveles · Lectura</span>
            </div>
        </div>
        <p class="next-hint" style="margin-top:16px;margin-bottom:0">
            Ingresa a un perfil de estudiante y elige «Juegos educativos» para acceder al mapa de niveles y guardar los resultados.
        </p>
    </div>
    @endif
</main>
    @include('partials.foxy-widget')
<script>
luminaTheme.bindToggle('dash-theme-btn');
</script>
</body>
</html>
