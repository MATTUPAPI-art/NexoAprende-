<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel profesional | Lúmina</title>
    <script>!function(){var m=localStorage.getItem('lumina.colorMode')||'system';if(m==='night')document.documentElement.dataset.colorMode='dark';else if(m==='day')document.documentElement.dataset.colorMode='light';}();</script>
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
            --success:      #16805d;
            --success-soft: #e8f7f1;
            --warn:         #9a6700;
            --warn-soft:    #fff8df;
            --white:        #ffffff;
            --border:       #D7DED4;
            --border-soft:  #E8EDE5;
            --bg:           #F7F6F0;
            --shadow-sm:    0 2px 8px rgba(23,37,34,.08);
            --shadow-md:    0 8px 28px rgba(23,37,34,.1);
            --ease:         cubic-bezier(.25,.46,.45,.94);
            --spring:       cubic-bezier(.34,1.56,.64,1);
        }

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
        .nav-link--active { color: var(--pine-dark); background: var(--pine-light); }

        .nav-actions { display: flex; align-items: center; gap: 8px; }

        .btn-nav-out {
            padding: 8px 14px; border-radius: 9px;
            border: 1px solid var(--border); background: white;
            color: var(--ink); font-size: .87rem; font-weight: 600;
            transition: all .18s var(--ease);
        }
        .btn-nav-out:hover { border-color: var(--pine); color: var(--pine-dark); }

        .btn-nav-logout {
            padding: 9px 14px; border-radius: 9px;
            background: var(--pine); color: white;
            font-size: .88rem; font-weight: 700; border: none;
            cursor: pointer; font-family: inherit; transition: all .18s var(--ease);
        }
        .btn-nav-logout:hover { background: var(--pine-dark); }
        .logout-form { margin: 0; }

        /* ─── CONTAINER ─── */
        .container { padding: 36px 0 64px; }

        /* ─── ALERT ─── */
        .alert-success {
            margin-bottom: 24px; padding: 15px 18px;
            border: 1px solid #9ed8b8; border-radius: 13px;
            color: #146c43; background: #e9f8f0; font-weight: 600;
        }

        /* ─── WELCOME BANNER ─── */
        .welcome-banner {
            padding: 32px 36px; border-radius: 22px;
            background: linear-gradient(135deg, var(--forest) 0%, #1d3330 100%);
            color: white; margin-bottom: 24px;
            box-shadow: 0 12px 40px rgba(23,37,34,.2);
            position: relative; overflow: hidden;
        }
        .welcome-banner::before {
            content: ''; position: absolute; top: -60px; right: -60px;
            width: 240px; height: 240px; border-radius: 50%;
            background: rgba(23,107,91,.25); filter: blur(60px); pointer-events: none;
        }
        .welcome-banner-eyebrow {
            font-size: .72rem; font-weight: 800; color: rgba(255,255,255,.65);
            letter-spacing: .07em; text-transform: uppercase; margin-bottom: 7px;
        }
        .welcome-banner h1 {
            font-size: clamp(1.9rem,4vw,2.8rem); font-weight: 850;
            letter-spacing: -.04em; margin-bottom: 8px; color: white;
        }
        .welcome-banner p { color: rgba(255,255,255,.72); line-height: 1.65; margin: 0; }

        /* ─── QUESTIONNAIRE CTA ─── */
        .q-cta {
            display: flex; align-items: center; justify-content: space-between;
            gap: 24px; padding: 24px 28px; border-radius: 18px;
            border: 1px solid #c5e4d8; background: white;
            box-shadow: var(--shadow-sm); margin-bottom: 24px;
        }
        .q-cta h2 { font-size: 1.15rem; font-weight: 800; margin-bottom: 5px; color: var(--pine-dark); }
        .q-cta p { color: var(--muted); font-size: .9rem; line-height: 1.6; margin: 0; }

        .btn-q {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 11px 20px; border-radius: 11px; flex-shrink: 0;
            background: var(--pine); color: white;
            font-weight: 700; font-size: .9rem; white-space: nowrap;
            transition: all .18s var(--ease);
        }
        .btn-q:hover { background: var(--pine-dark); transform: translateY(-1px); }

        /* ─── GRID ─── */
        .main-grid {
            display: grid; grid-template-columns: 1fr 1fr; gap: 22px;
        }
        .col-full { grid-column: 1 / -1; }

        /* ─── CARD ─── */
        .card {
            padding: 26px; border-radius: 20px;
            border: 1px solid var(--border-soft); background: white;
            box-shadow: var(--shadow-sm);
        }
        .card h2 { font-size: 1.1rem; font-weight: 800; margin-bottom: 20px; }

        /* ─── ACTIVITY STATS ─── */
        .act-stat-list { list-style: none; padding: 0; margin: 0; display: grid; gap: 12px; }
        .act-stat-item { display: grid; gap: 6px; }

        .act-stat-row {
            display: flex; align-items: center; justify-content: space-between; gap: 10px;
        }
        .act-stat-name { font-size: .9rem; font-weight: 700; }
        .act-stat-count {
            font-size: .82rem; font-weight: 700; color: var(--pine-dark);
            background: var(--pine-light); padding: 3px 9px; border-radius: 999px;
        }

        .act-bar-track {
            height: 8px; border-radius: 999px; background: var(--border-soft); overflow: hidden;
        }
        .act-bar-fill {
            height: 100%; border-radius: 999px;
            background: linear-gradient(90deg, var(--pine), #2a9478);
            transition: width .6s var(--ease);
        }

        .pending-note {
            margin-top: 16px; padding: 12px 14px; border-radius: 11px;
            background: var(--warn-soft); color: var(--warn); font-size: .87rem;
            border-left: 3px solid var(--amber);
        }

        /* ─── PROFESSIONAL INFO ─── */
        .info-dl { display: grid; gap: 0; margin: 0; }
        .info-dl div {
            padding: 13px 0; border-bottom: 1px solid var(--border-soft);
        }
        .info-dl div:last-child { padding-bottom: 0; border-bottom: none; }
        .info-dl dt { font-size: .78rem; font-weight: 800; color: var(--muted); text-transform: uppercase; letter-spacing: .04em; margin-bottom: 4px; }
        .info-dl dd { margin: 0; font-weight: 700; line-height: 1.5; }

        .verify-badge {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 5px 11px; border-radius: 999px; font-size: .8rem; font-weight: 800;
        }
        .verify-badge--ok { background: var(--success-soft); color: var(--success); }
        .verify-badge--pending { background: var(--warn-soft); color: var(--warn); }
        .verify-badge--unverified { background: #f5f5f5; color: var(--muted); }

        .profile-link {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 10px 14px; border-radius: 11px; border: 1px solid var(--border);
            color: var(--ink); font-size: .87rem; font-weight: 700; margin-top: 16px;
            transition: all .18s var(--ease);
        }
        .profile-link:hover { border-color: var(--pine); color: var(--pine-dark); background: var(--pine-light); }

        /* ─── CHILD PROFILES ─── */
        .consented-profiles { display: grid; gap: 12px; }

        .cp-card {
            padding: 16px 18px; border-radius: 14px;
            border: 1px solid var(--border-soft); background: #FAFAF8;
            transition: all .2s var(--ease);
        }
        .cp-card:hover { border-color: var(--pine); box-shadow: var(--shadow-sm); }

        .cp-header { margin-bottom: 12px; }
        .cp-name { font-size: 1rem; font-weight: 800; display: block; margin-bottom: 4px; }
        .cp-meta { color: var(--muted); font-size: .84rem; }

        .btn-progress {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 10px 15px; border-radius: 10px;
            background: var(--pine); color: white;
            font-weight: 700; font-size: .84rem;
            transition: all .18s var(--ease);
        }
        .btn-progress:hover { background: var(--pine-dark); transform: translateY(-1px); }

        .empty-state {
            padding: 22px; border: 2px dashed var(--border); border-radius: 14px;
            color: var(--muted); line-height: 1.7; text-align: center;
        }

        /* ─── PRIVACY NOTE ─── */
        .privacy-note {
            margin-top: 22px; padding: 16px 18px; border-radius: 13px;
            border-left: 3px solid var(--pine); background: var(--pine-light);
            color: var(--pine-dark); font-size: .9rem; line-height: 1.6;
        }

        /* ─── FOCUS ─── */
        a:focus-visible, button:focus-visible {
            outline: 3px solid var(--pine); outline-offset: 3px; border-radius: 6px;
        }

        /* ─── RESPONSIVE ─── */
        @media (max-width: 860px) {
            .main-grid { grid-template-columns: 1fr; }
            .q-cta { flex-direction: column; align-items: stretch; }
            .btn-q { width: 100%; justify-content: center; }
        }
        @media (max-width: 640px) {
            .nav-links { display: none; }
            .ham-btn { display: flex; }
            .welcome-banner { padding: 24px; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation: none !important; transition-duration: .01ms !important; }
        }

        /* ─── THEME TOGGLE ─── */
        .btn-theme {
            width: 38px; height: 38px; padding: 0;
            background: none; border: 1px solid var(--border); border-radius: 9px;
            color: var(--ink); cursor: pointer; font-size: 1.1rem; line-height: 1;
            font-family: inherit; transition: all .18s var(--ease); flex-shrink: 0;
        }
        .btn-theme:hover { background: var(--pine-light); border-color: var(--pine); }

        /* ─── HAMBURGER ─── */
        .ham-btn {
            display: none; width: 38px; height: 38px; padding: 7px;
            background: none; border: 1px solid var(--border); border-radius: 9px;
            color: var(--ink); cursor: pointer; flex-direction: column;
            justify-content: center; gap: 4px; transition: all .18s var(--ease); flex-shrink: 0;
        }
        .ham-btn:hover { background: var(--pine-light); border-color: var(--pine); }
        .ham-btn span { display: block; width: 18px; height: 2px; background: currentColor; border-radius: 2px; transition: all .2s var(--ease); }
        .ham-btn[aria-expanded=true] span:nth-child(1) { transform: translateY(6px) rotate(45deg); }
        .ham-btn[aria-expanded=true] span:nth-child(2) { opacity: 0; }
        .ham-btn[aria-expanded=true] span:nth-child(3) { transform: translateY(-6px) rotate(-45deg); }

        .nav-mobile {
            background: white; border-bottom: 1px solid var(--border-soft);
            padding: 12px 16px; display: flex; flex-direction: column; gap: 4px;
        }
        .nav-mobile[hidden] { display: none !important; }
        .nav-mobile .nav-link { padding: 10px 14px; font-size: .95rem; }

        /* ─── SUB-NAV STRIP ─── */
        .sub-nav {
            display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 20px;
            padding: 10px 14px; border-radius: 13px;
            background: white; border: 1px solid var(--border-soft);
            box-shadow: var(--shadow-sm);
        }
        .sub-nav .nav-link { font-size: .88rem; }

        /* ─── DARK MODE ─── */
        [data-color-mode=dark] {
            color-scheme: dark;
            --bg: #172522; --ink: #f7f6f0; --muted: #9cb0a8;
            --border: #2e4740; --border-soft: #264038; --white: #1d3330;
        }
        [data-color-mode=dark] .topbar {
            background: rgba(23,37,34,.96); border-color: rgba(46,71,64,.9);
        }
        [data-color-mode=dark] :is(.card, .q-cta, .sub-nav) {
            background: #1d3330; border-color: #2e4740;
        }
        [data-color-mode=dark] .cp-card { background: #172522; border-color: #2e4740; }
        [data-color-mode=dark] .welcome-banner {
            background: linear-gradient(135deg, #0f1d1a 0%, #172522 100%);
        }
        [data-color-mode=dark] .nav-mobile { background: #1d3330; border-color: #2e4740; }
        [data-color-mode=dark] .btn-nav-out { background: #1d3330; border-color: #2e4740; }
        [data-color-mode=dark] .privacy-note { background: #1a3028; }
        [data-color-mode=dark] .info-dl div { border-color: #2e4740; }
        [data-color-mode=dark] .empty-state { border-color: #2e4740; }
        [data-color-mode=dark] .pending-note { background: #2a2010; }
        [data-color-mode=dark] .act-bar-track { background: #2e4740; }
        [data-color-mode=dark] .alert-success { background: #1a3028; border-color: #2e5c48; color: #7ecbab; }
        [data-color-mode=dark] .verify-badge--ok { background: #1a3028; color: #7ecbab; }
        [data-color-mode=dark] .verify-badge--pending { background: #2a2010; color: #d4a860; }
        [data-color-mode=dark] .verify-badge--unverified { background: #263d34; color: #9ab5aa; }
        [data-color-mode=dark] .btn-nav-icon { background: #1d3330; border-color: #2e4740; color: #9ab5aa; }
        [data-color-mode=dark] .btn-nav-icon:hover { border-color: var(--pine); color: #2a9d84; background: #132d26; }

        /* ─── NAV ICON BUTTONS ─── */
        .btn-nav-icon {
            display: inline-flex; align-items: center; justify-content: center;
            width: 38px; height: 38px; border-radius: 9px;
            border: 1px solid var(--border); background: white;
            color: var(--muted); transition: all .18s var(--ease); flex-shrink: 0;
        }
        .btn-nav-icon:hover { border-color: var(--pine); color: var(--pine-dark); background: var(--pine-light); }

        /* ─── PHOTO BADGE ─── */
        .pro-photo {
            width: 72px; height: 72px; border-radius: 50%; object-fit: cover;
            border: 3px solid rgba(255,255,255,.3); flex-shrink: 0;
        }
        .welcome-banner-inner {
            display: flex; align-items: center; gap: 20px;
        }
        .cp-actions {
            display: flex; gap: 8px; flex-wrap: wrap; margin-top: 10px;
        }
        .btn-msg {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 8px 13px; border-radius: 9px; border: 1px solid #c5e4d8;
            background: var(--pine-light); color: var(--pine-dark);
            font-weight: 700; font-size: .82rem; transition: all .18s var(--ease);
        }
        .btn-msg:hover { background: var(--pine); color: white; border-color: var(--pine); }
        [data-color-mode=dark] .btn-msg { background: #132d26; border-color: #1e4a38; color: #7ecbab; }
        [data-color-mode=dark] .btn-msg:hover { background: var(--pine); color: white; }
    </style>
</head>

<body>
<header class="topbar">
    <nav class="nav" aria-label="Navegación profesional">
        <a class="brand" href="{{ route('inicio') }}">
            <span class="brand-mark" aria-hidden="true">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                    <circle cx="8" cy="4.5" r="2.5" fill="white" opacity=".95"/>
                    <path d="M2 13c0-3.3 2.7-6 6-6s6 2.7 6 6" stroke="white" stroke-width="1.6" stroke-linecap="round" fill="none" opacity=".8"/>
                </svg>
            </span>
            <span>Lúmina</span>
        </a>

        <div class="nav-links">
            <a class="nav-link nav-link--active" href="{{ route('professional.dashboard') }}">Panel</a>
            <a class="nav-link" href="{{ route('professional.questionnaires.index') }}">Cuestionarios</a>
            <a class="nav-link" href="{{ route('professional.profile.edit') }}">Mi perfil</a>
            @if ($consentsAvailable)
                <a class="nav-link" href="{{ route('professional.invitations') }}">Solicitudes</a>
            @endif
            <a class="nav-link" href="{{ route('foxy.show') }}">Foxy</a>
        </div>

        <div class="nav-actions">
            @if (\App\Http\Controllers\EducationalMessagingController::available())
                <a class="btn-nav-icon" href="{{ route('educational-messages.index') }}" aria-label="Mensajes educativos" title="Mensajes educativos">
                    <svg width="17" height="17" viewBox="0 0 17 17" fill="none" aria-hidden="true"><path d="M2 3.5h13a1 1 0 0 1 1 1V12a1 1 0 0 1-1 1H2a1 1 0 0 1-1-1V4.5a1 1 0 0 1 1-1z" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/><path d="M1 4.5l6.5 4.8a1.5 1.5 0 0 0 1.8 0L16 4.5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
                </a>
            @endif
            <button type="button" id="pd-theme-btn" class="btn-nav-icon" aria-label="Cambiar tema de color" title="Cambiar tema">◑</button>
            <button type="button" class="ham-btn" id="pd-ham-btn"
                    aria-expanded="false" aria-controls="pd-nav-mobile" aria-label="Menú">
                <span></span><span></span><span></span>
            </button>
            <a class="btn-nav-out" href="{{ route('account.security') }}">Seguridad</a>
            <form class="logout-form" method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="btn-nav-logout" type="submit">Cerrar sesión</button>
            </form>
        </div>
    </nav>
</header>
<div class="nav-mobile" id="pd-nav-mobile" role="navigation" aria-label="Menú profesional" hidden>
    <a class="nav-link nav-link--active" href="{{ route('professional.dashboard') }}">Panel</a>
    <a class="nav-link" href="{{ route('professional.questionnaires.index') }}">Cuestionarios</a>
    <a class="nav-link" href="{{ route('professional.profile.edit') }}">Mi perfil</a>
    @if ($consentsAvailable)
        <a class="nav-link" href="{{ route('professional.invitations') }}">Solicitudes</a>
    @endif
    <a class="nav-link" href="{{ route('foxy.show') }}">Foxy</a>
    <a class="nav-link" href="{{ route('account.security') }}">Seguridad</a>
</div>

<main class="container">
    @include('partials.consent-guard')
    <nav class="sub-nav" aria-label="Recursos profesionales">
        @include('partials.inbox-link')
        @if ($professional->verified && \App\Models\ProfessionalTemplate::available())
            <a class="nav-link" href="{{ route('professional.templates.index') }}">Plantillas</a>
        @endif
        <a class="nav-link" href="{{ route('foxy.show') }}">Ayuda de Foxy</a>
        @if (\App\Http\Controllers\EducationalMessagingController::available())
            <a class="nav-link" href="{{ route('educational-messages.index') }}">Mensajes educativos</a>
        @endif
    </nav>

    @if (session('success'))
        <div class="alert-success" role="status">{{ session('success') }}</div>
    @endif

    <!-- Welcome -->
    <section class="welcome-banner">
        <div class="welcome-banner-inner">
            <img class="pro-photo"
                 src="{{ route('professional.profile.photo.show') }}"
                 alt="{{ auth()->user()->name }}"
                 onerror="this.style.display='none'">
            <div>
                <p class="welcome-banner-eyebrow">Panel profesional</p>
                <h1>Bienvenido, {{ auth()->user()->name }}</h1>
                @if ($professional->specialty)
                    <p style="margin:0;opacity:.8;font-size:.95rem;">{{ $professional->specialty }}
                        @if ($professional->years_experience) · {{ $professional->years_experience }} años de experiencia @endif
                    </p>
                @endif
                @if ($professional->biography)
                    <p style="margin:6px 0 0;opacity:.7;font-size:.88rem;line-height:1.5;">{{ Str::limit($professional->biography, 120) }}</p>
                @endif
            </div>
        </div>
    </section>

    <!-- Questionnaire CTA -->
    <section class="q-cta">
        <div>
            <h2>Cuestionarios educativos</h2>
            <p>
                Crea y gestiona cuestionarios personalizados para acompañar
                el proceso educativo de las familias autorizadas.
            </p>
        </div>
        <a class="btn-q" href="{{ route('professional.questionnaires.index') }}">
            Administrar cuestionarios
            <svg width="14" height="14" viewBox="0 0 14 14" fill="none" aria-hidden="true"><path d="M5 3l4 4-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
        </a>
    </section>

    <!-- Sesiones -->
    <div class="card col-full" style="margin-bottom:22px;">
        <h2>Sesiones completadas por actividad</h2>

        @php $maximum = max(1, (int) $activityCounts->max()); @endphp
        <ul class="act-stat-list">
            @foreach ($activityCatalog as $code => $activity)
                @php $count = (int) $activityCounts->get($code, 0); @endphp
                <li class="act-stat-item" aria-label="{{ $activity['name'] }} · {{ $count }} {{ $count === 1 ? 'sesión' : 'sesiones' }}">
                    <div class="act-stat-row">
                        <span class="act-stat-name" id="sessions-{{ $code }}">{{ $activity['name'] }}</span>
                        <span class="act-stat-count">{{ $count }} {{ $count === 1 ? 'sesión' : 'sesiones' }}</span>
                    </div>
                    <div class="act-bar-track" role="meter" aria-labelledby="sessions-{{ $code }}" aria-valuenow="{{ $count }}" aria-valuemin="0" aria-valuemax="{{ $maximum }}">
                        <div class="act-bar-fill" style="width:{{ $maximum > 0 ? round($count / $maximum * 100) : 0 }}%"></div>
                    </div>
                </li>
            @endforeach
        </ul>

        @if ($pendingActivities !== null)
            <div class="pending-note">
                Actividades asignadas pendientes de completar: <strong>{{ $pendingActivities }}</strong>
            </div>
        @endif
    </div>

    <div class="main-grid">
        <!-- Professional Info -->
        <section class="card">
            <h2>Mi perfil profesional</h2>

            @if ($professional->public_id)
                @include('partials.public-id')
            @endif

            <dl class="info-dl">
                <div>
                    <dt>Especialidad</dt>
                    <dd>{{ $professional->specialty }}</dd>
                </div>
                <div>
                    <dt>Número de matrícula</dt>
                    <dd>{{ $professional->license_number }}</dd>
                </div>
                <div>
                    <dt>Experiencia</dt>
                    <dd>{{ $professional->years_experience }} años</dd>
                </div>
                <div>
                    <dt>Verificación</dt>
                    <dd>
                        @if ($professional->verified)
                            <span class="verify-badge verify-badge--ok" data-verified="true">✓ Perfil verificado</span>
                        @else
                            <span class="verify-badge verify-badge--pending"
                                  data-verified="false"
                                  class="profile-verification">
                                {{ $professional->verificationLabel() }}
                            </span>
                        @endif
                    </dd>
                </div>
                @if ($professional->biography)
                    <div>
                        <dt>Presentación</dt>
                        <dd>{{ $professional->biography }}</dd>
                    </div>
                @endif
            </dl>

            <a class="profile-link" href="{{ route('professional.profile.edit') }}">
                <svg width="14" height="14" viewBox="0 0 14 14" fill="none" aria-hidden="true"><path d="M10 2l2 2-7 7H3V9l7-7z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Editar perfil y verificación
            </a>
        </section>

        <!-- Child Profiles -->
        <section class="card">
            <h2>Perfiles infantiles autorizados</h2>

            @if ($consentsAvailable)
                <p style="margin-bottom:16px;font-size:.88rem;">
                    <a href="{{ route('professional.invitations') }}" style="color:var(--pine-dark);font-weight:700;">
                        → Revisar solicitudes de acompañamiento
                    </a>
                </p>
            @endif

            @forelse ($professional->childProfiles as $profile)
                <article class="cp-card">
                    <div class="cp-header">
                        <strong class="cp-name">{{ $profile->name }}</strong>
                        <span class="cp-meta">{{ $profile->age }} años · Tutor: {{ $profile->user->name }}</span>
                    </div>
                    <div class="cp-actions">
                        <a class="btn-progress" href="{{ route('professional.child-profiles.progress', $profile) }}">
                            Consultar progreso
                            <svg width="13" height="13" viewBox="0 0 13 13" fill="none" aria-hidden="true"><path d="M4.5 2.5l4 4-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                        </a>
                        @if (\App\Http\Controllers\EducationalMessagingController::available())
                            <a class="btn-msg" href="{{ route('educational-messages.index') }}">
                                <svg width="13" height="13" viewBox="0 0 13 13" fill="none" aria-hidden="true"><path d="M1.5 2.5h10a1 1 0 0 1 1 1V9a1 1 0 0 1-1 1h-10a1 1 0 0 1-1-1V3.5a1 1 0 0 1 1-1z" stroke="currentColor" stroke-width="1.3"/><path d="M1 3l5 3.5L11 3" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/></svg>
                                Mensajes
                            </a>
                        @endif
                    </div>
                </article>
            @empty
                <div class="empty-state">
                    <p>Todavía no tienes perfiles infantiles autorizados.</p>
                    <p style="margin:0;font-size:.88rem;">
                        El tutor debe autorizar tu acceso desde el perfil infantil
                        correspondiente usando tu identificador público.
                    </p>
                </div>
            @endforelse
        </section>
    </div>

    <aside class="privacy-note">
        La información mostrada tiene una finalidad educativa y descriptiva.
        No reemplaza una evaluación clínica ni constituye un diagnóstico.
    </aside>
</main>
    @include('partials.foxy-widget')
<script>
(function () {
    var MODES = ['system', 'day', 'night'];
    var ICONS = { system: '◑', day: '☀', night: '☾' };
    var KEY = 'lumina.colorMode';
    var themeBtn = document.getElementById('pd-theme-btn');
    var htmlEl = document.documentElement;
    function applyMode(mode) {
        if (mode === 'day') htmlEl.dataset.colorMode = 'light';
        else if (mode === 'night') htmlEl.dataset.colorMode = 'dark';
        else delete htmlEl.dataset.colorMode;
        if (themeBtn) themeBtn.textContent = ICONS[mode] || '◑';
        localStorage.setItem(KEY, mode);
    }
    var saved = localStorage.getItem(KEY) || 'system';
    applyMode(saved);
    if (themeBtn) {
        themeBtn.addEventListener('click', function () {
            var current = localStorage.getItem(KEY) || 'system';
            var next = MODES[(MODES.indexOf(current) + 1) % MODES.length];
            applyMode(next);
        });
    }
    var hamBtn = document.getElementById('pd-ham-btn');
    var mobileNav = document.getElementById('pd-nav-mobile');
    if (hamBtn && mobileNav) {
        hamBtn.addEventListener('click', function () {
            var expanded = hamBtn.getAttribute('aria-expanded') === 'true';
            hamBtn.setAttribute('aria-expanded', String(!expanded));
            if (expanded) mobileNav.setAttribute('hidden', '');
            else mobileNav.removeAttribute('hidden');
        });
    }
})();
</script>
</body>
</html>
