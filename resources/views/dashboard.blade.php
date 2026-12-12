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
            --pine: #176B5B; --pine-dark: #105446; --pine-light: #e6f4ef;
            --forest: #172522; --cream: #F7F6F0; --amber: #D99A45; --amber-soft: #FFF3D9;
            --ink: #25342F; --muted: #53635b; --surface: #ffffff; --surface-2: #FAFAF7;
            --border: #D7DED4; --border-soft: #E8EDE5; --bg: #F7F6F0;
            --danger: #b42318; --danger-soft: #fff1f0;
            --shadow-sm: 0 2px 8px rgba(23,37,34,.07);
            --shadow-md: 0 14px 34px rgba(23,37,34,.12);
            --ease: cubic-bezier(.25,.46,.45,.94);
            --spring: cubic-bezier(.34,1.56,.64,1);
        }
        [data-color-mode=dark] {
            color-scheme: dark;
            --bg: #172522; --ink: #f2f7f4; --muted: #a8c5ba; --surface: #1d3330; --surface-2: #203a35;
            --border: #3d5c50; --border-soft: #2d4a3d; --pine-light: #1f4339; --pine-dark: #9bd7c2;
            --amber-soft: #3a2c12; --danger: #ff9b90; --danger-soft: #3a1d1a;
            --shadow-sm: 0 2px 8px rgba(0,0,0,.25); --shadow-md: 0 14px 34px rgba(0,0,0,.4);
        }
        @media (prefers-color-scheme:dark) { [data-color-mode=light] { color-scheme: light; } }

        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0; background: var(--bg); color: var(--ink);
            font-family: 'Nunito Sans', 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        h1, h2, h3 { margin-top: 0; }
        p { margin-top: 0; }
        a { color: inherit; text-decoration: none; }
        :is(a, button):focus-visible { outline: 3px solid var(--pine); outline-offset: 3px; border-radius: 8px; }
        [data-color-mode=dark] :is(a, button):focus-visible { outline-color: #8fd3bd; }

        .container { width: min(1160px, calc(100% - 32px)); margin: 0 auto; padding: 30px 0 72px; }

        .reveal { animation: rise .45s var(--ease) both; animation-delay: calc(var(--i, 0) * 60ms); }
        @keyframes rise { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: none; } }

        .alert-success {
            margin-bottom: 22px; padding: 14px 18px; border: 1px solid #9ed8b8; border-radius: 14px;
            color: #146c43; background: #e9f8f0; font-weight: 700;
        }
        [data-color-mode=dark] .alert-success { background: #1a3028; border-color: #2e5c48; color: #7ecbab; }

        /* ─── Bienvenida ─── */
        .welcome {
            display: flex; align-items: flex-end; justify-content: space-between; gap: 22px; flex-wrap: wrap;
            margin-bottom: 22px;
        }
        .welcome-eyebrow { margin-bottom: 6px; color: var(--pine); font-size: .74rem; font-weight: 900; letter-spacing: .08em; text-transform: uppercase; }
        [data-color-mode=dark] .welcome-eyebrow { color: #8fd3bd; }
        .welcome h1 { margin-bottom: 6px; font-size: clamp(1.8rem, 4vw, 2.6rem); font-weight: 900; letter-spacing: -.04em; overflow-wrap: anywhere; }
        .welcome-desc { max-width: 560px; margin: 0; color: var(--muted); line-height: 1.6; }
        .session-badge {
            display: inline-flex; align-items: center; gap: 7px; padding: 8px 13px; border-radius: 999px;
            background: var(--pine-light); color: var(--pine-dark); font-size: .8rem; font-weight: 800; white-space: nowrap;
        }

        /* ─── Resumen ─── */
        .stats-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; margin-bottom: 26px; }
        .stat-card {
            display: flex; align-items: center; gap: 14px; padding: 16px 18px;
            border: 1px solid var(--border-soft); border-radius: 18px; background: var(--surface); box-shadow: var(--shadow-sm);
        }
        .stat-icon { display: grid; place-items: center; width: 46px; height: 46px; border-radius: 14px; flex-shrink: 0; }
        .stat-icon--profiles { background: #e6f4ef; color: #176B5B; }
        .stat-icon--acts { background: #fff4e0; color: #9A5B0B; }
        .stat-icon--quest { background: #eef2ff; color: #3651c9; }
        [data-color-mode=dark] .stat-icon--profiles { background: #1a4a3a; color: #8fd3bd; }
        [data-color-mode=dark] .stat-icon--acts { background: #3a2800; color: #f3c98a; }
        [data-color-mode=dark] .stat-icon--quest { background: #1e2a4a; color: #aab9ff; }
        .stat-label { display: block; margin-bottom: 2px; color: var(--muted); font-size: .82rem; font-weight: 700; }
        .stat-value { font-size: 1.6rem; font-weight: 900; letter-spacing: -.03em; line-height: 1.1; font-variant-numeric: tabular-nums; }

        /* ─── Panel ─── */
        .panel-card {
            margin-bottom: 22px; padding: 24px; border: 1px solid var(--border-soft); border-radius: 22px;
            background: var(--surface); box-shadow: var(--shadow-sm);
        }
        .panel-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; flex-wrap: wrap; margin-bottom: 16px; }
        .panel-card-title { margin-bottom: 4px; font-size: 1.2rem; font-weight: 900; letter-spacing: -.02em; }
        .panel-card-desc { margin: 0; color: var(--muted); font-size: .9rem; line-height: 1.55; }
        .result-count { margin: 0 0 14px; color: var(--muted); font-size: .86rem; font-weight: 700; }
        .result-count strong { color: var(--ink); }

        .btn-new {
            display: inline-flex; align-items: center; gap: 7px; min-height: 44px; padding: 10px 16px; border-radius: 12px;
            background: #105446; color: #fff; font-size: .9rem; font-weight: 800;
            transition: background .18s var(--ease), transform .18s var(--ease);
        }
        .btn-new:hover { background: #0c4337; transform: translateY(-1px); }

        /* ─── Tarjetas de perfil ─── */
        .profiles-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 300px), 1fr)); gap: 14px; }
        .profile-card {
            --sc: #176B5B; --sd: #105446; --ss: #e6f4ef;
            position: relative; display: flex; flex-direction: column; gap: 12px; padding: 16px;
            border: 1px solid var(--border-soft); border-top: 4px solid var(--sc); border-radius: 18px;
            background: linear-gradient(180deg, var(--ss), var(--surface) 46%);
            transition: transform .22s var(--ease), box-shadow .22s var(--ease), border-color .22s var(--ease);
        }
        .profile-card:hover { transform: translateY(-3px); box-shadow: var(--shadow-md); }
        .profile-card:focus-within { border-color: var(--sc); box-shadow: 0 0 0 3px color-mix(in srgb, var(--sc) 25%, transparent), var(--shadow-md); }
        .profile-card--infantil { --sc: #E97C2F; --sd: #8A4308; --ss: #FFF4DF; }
        .profile-card--preadolescente { --sc: #176B5B; --sd: #105446; --ss: #e6f4ef; }
        .profile-card--adolescente { --sc: #2563EB; --sd: #1E4FC2; --ss: #EEF2FF; }
        [data-color-mode=dark] .profile-card--infantil { --sd: #f6c08e; --ss: #2a2010; }
        [data-color-mode=dark] .profile-card--preadolescente { --sc: #2a9d84; --sd: #9bd7c2; --ss: #12302a; }
        [data-color-mode=dark] .profile-card--adolescente { --sc: #5b8cff; --sd: #b6c9ff; --ss: #1a2240; }

        .profile-header { display: flex; align-items: center; gap: 12px; }
        .profile-avatar {
            display: grid; place-items: center; width: 56px; height: 56px; flex-shrink: 0; overflow: hidden;
            border-radius: 50%; background: var(--surface); box-shadow: 0 0 0 3px var(--sc);
            transition: transform .3s var(--spring);
        }
        .profile-avatar :is(svg, img) { width: 50px; height: 50px; }
        .profile-card:hover .profile-avatar { transform: rotate(-5deg) scale(1.05); }
        .profile-identity { min-width: 0; flex: 1 1 8rem; }
        .profile-name { display: block; margin-bottom: 3px; font-size: 1.05rem; font-weight: 900; overflow-wrap: break-word; hyphens: auto; }
        .profile-age { color: var(--muted); font-size: .84rem; font-weight: 700; margin-inline-end: 6px; }
        .stage-badge {
            display: inline-flex; margin-top: 4px; padding: 4px 9px; border-radius: 999px; flex-shrink: 0;
            color: var(--sd); background: var(--ss); border: 1px solid color-mix(in srgb, var(--sc) 35%, transparent);
            font-size: .72rem; font-weight: 900;
        }

        .btn-enter {
            display: flex; width: 100%; min-height: 48px; align-items: center; justify-content: center; gap: 8px;
            border: 0; border-radius: 13px; background: var(--sd); color: #fff;
            font: inherit; font-size: .96rem; font-weight: 900; cursor: pointer;
            box-shadow: 0 4px 14px color-mix(in srgb, var(--sc) 35%, transparent);
            transition: transform .18s var(--ease), box-shadow .18s var(--ease), filter .18s var(--ease);
        }
        [data-color-mode=dark] .btn-enter { background: var(--sc); color: #0d1a17; }
        .btn-enter:hover { transform: translateY(-2px); filter: brightness(1.06); box-shadow: 0 8px 20px color-mix(in srgb, var(--sc) 40%, transparent); }
        .btn-enter:active { transform: scale(.98); }
        .btn-enter svg { transition: transform .2s var(--ease); }
        .btn-enter:hover svg { transform: translateX(3px); }

        .profile-actions { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 6px; }
        .profile-actions a {
            position: relative; display: grid; justify-items: center; align-content: center; gap: 4px; min-height: 60px; padding: 8px 4px;
            border: 1px solid var(--border-soft); border-radius: 12px; background: var(--surface-2); color: var(--ink);
            font-size: .74rem; font-weight: 800; line-height: 1.2; text-align: center;
            transition: border-color .18s var(--ease), color .18s var(--ease), transform .18s var(--ease), background .18s var(--ease);
        }
        .profile-actions a svg { color: var(--sd); }
        .profile-actions a:hover { border-color: var(--sc); color: var(--sd); background: var(--ss); transform: translateY(-1px); }
        .pending-badge {
            position: absolute; top: 5px; right: 6px; min-width: 18px; height: 18px; padding: 0 5px; border-radius: 999px;
            background: var(--sc); color: #fff; font-size: .66rem; font-weight: 900; line-height: 18px;
        }
        [data-color-mode=dark] .pending-badge { color: #0d1a17; }
        .profile-footer { display: flex; justify-content: flex-end; }
        .btn-danger {
            display: inline-flex; align-items: center; gap: 5px; min-height: 36px; padding: 6px 10px; border-radius: 9px;
            color: var(--danger); font-size: .78rem; font-weight: 800; transition: background .18s var(--ease);
        }
        .btn-danger:hover { background: var(--danger-soft); }

        .add-tile {
            display: grid; place-items: center; align-content: center; gap: 8px; min-height: 200px; padding: 20px;
            border: 2px dashed var(--border); border-radius: 18px; color: var(--muted); font-weight: 800; text-align: center;
            transition: border-color .2s var(--ease), color .2s var(--ease), background .2s var(--ease);
        }
        .add-tile span:first-child {
            display: grid; place-items: center; width: 48px; height: 48px; border-radius: 50%; background: var(--pine-light); color: var(--pine-dark);
            transition: transform .3s var(--spring);
        }
        .add-tile:hover { border-color: var(--pine); color: var(--pine-dark); background: color-mix(in srgb, var(--pine-light) 50%, transparent); }
        .add-tile:hover span:first-child { transform: rotate(90deg); }

        .empty-state {
            padding: 28px 20px; border: 2px dashed var(--border); border-radius: 18px;
            color: var(--muted); line-height: 1.6; text-align: center;
        }
        .empty-state strong { display: block; margin-bottom: 4px; color: var(--ink); font-size: 1.02rem; }
        .empty-state a { color: var(--pine-dark); font-weight: 800; text-decoration: underline; }

        /* ─── Configuración ─── */
        .settings-link {
            display: inline-flex; align-items: center; gap: .5rem; min-height: 44px; padding: .55rem .9rem; border-radius: 12px;
            border: 1px solid var(--border); background: var(--surface-2); color: var(--pine-dark); font-size: .92rem; font-weight: 800;
            transition: border-color .18s var(--ease), background .18s var(--ease);
        }
        .settings-link:hover { border-color: var(--pine); background: var(--pine-light); }

        /* ─── Portadas informativas ─── */
        .games-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 170px), 1fr)); gap: 14px; }
        .game-card {
            overflow: hidden; border: 1px solid var(--border-soft); border-radius: 16px; background: var(--surface);
            transition: transform .22s var(--ease), box-shadow .22s var(--ease);
        }
        .game-card:hover { transform: translateY(-3px); box-shadow: var(--shadow-md); }
        .game-card img { display: block; width: 100%; height: auto; aspect-ratio: 8 / 5; object-fit: cover; transition: transform .4s var(--ease); }
        .game-card:hover img { transform: scale(1.04); }
        .game-card-body { padding: 10px 12px 13px; }
        .game-card-name { display: block; margin-bottom: 3px; font-size: .92rem; font-weight: 900; }
        .game-card-desc { margin: 0 0 6px; color: var(--muted); font-size: .78rem; line-height: 1.45; }
        .game-card-meta { display: inline-block; padding: 2px 8px; border-radius: 999px; background: var(--pine-light); color: var(--pine-dark); font-size: .7rem; font-weight: 800; }
        .next-hint {
            margin: 16px 0 0; padding: 13px 15px; border-radius: 12px; border-left: 3px solid var(--amber);
            background: var(--amber-soft); color: #7a4d0a; font-size: .87rem; line-height: 1.55;
        }
        [data-color-mode=dark] .next-hint { color: #f0cf96; }

        @media (max-width: 860px) { .stats-grid { grid-template-columns: 1fr 1fr; } .stats-grid .stat-card:first-child { grid-column: 1 / -1; } }
        @media (max-width: 520px) {
            .container { width: calc(100% - 24px); padding-top: 22px; }
            .stats-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; }
            .stats-grid .stat-card:first-child { grid-column: auto; }
            .stat-card { flex-direction: column; align-items: flex-start; gap: 6px; padding: 12px; border-radius: 14px; }
            .stat-icon { width: 34px; height: 34px; border-radius: 10px; }
            .stat-icon svg { width: 18px; height: 18px; }
            .stat-label { font-size: .7rem; line-height: 1.25; }
            .stat-value { font-size: 1.3rem; }
            .panel-card { padding: 18px 14px; border-radius: 18px; }
            .btn-new { width: 100%; justify-content: center; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation: none !important; transition-duration: .01ms !important; }
        }
    </style>
</head>

<body>
@include('partials.dashboard-background', ['backgroundOwner' => auth()->user()])
@include('partials.dashboard-nav')
<main class="container">
    @include('partials.consent-guard')

    @if (session('success'))
        <div class="alert-success" role="status">{{ session('success') }}</div>
    @endif

    <section class="welcome reveal">
        <div>
            <p class="welcome-eyebrow">Panel del tutor</p>
            <h1>Hola, {{ \App\Services\DashboardPreferences::read(auth()->user())['nickname'] ?? auth()->user()->name }}</h1>
            <p class="welcome-desc">Administra los perfiles educativos, entra al modo supervisado y revisa el progreso descriptivo de cada estudiante.</p>
        </div>
        <span class="session-badge">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3.5 5 6v5.5c0 4.3 3 7.6 7 9 4-1.4 7-4.7 7-9V6l-7-2.5Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>
            Sesión protegida
        </span>
    </section>

    <section class="stats-grid" aria-label="Resumen del panel">
        <div class="stat-card reveal" style="--i:1">
            <span class="stat-icon stat-icon--profiles" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none"><circle cx="9" cy="8.5" r="3.5" stroke="currentColor" stroke-width="2"/><path d="M3 19.5a6 6 0 0 1 12 0M16 5.5a3.5 3.5 0 0 1 0 6.5M18.5 14a6 6 0 0 1 2.5 5.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
            </span>
            <span>
                <span class="stat-label">Estudiantes registrados</span>
                <span class="stat-value">{{ $totalProfiles }}</span>
            </span>
        </div>
        <div class="stat-card reveal" style="--i:2">
            <span class="stat-icon stat-icon--acts" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none"><rect x="5" y="4" width="14" height="17" rx="2.5" stroke="currentColor" stroke-width="2"/><path d="M9 4V3h6v1M9 11l2 2 4-4M9 17h6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </span>
            <span>
                <span class="stat-label">Actividades asignadas pendientes</span>
                <span class="stat-value">{{ $pendingActivities->sum() }}</span>
            </span>
        </div>
        <div class="stat-card reveal" style="--i:3">
            <span class="stat-icon stat-icon--quest" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="M5 18.5V6.5A2.5 2.5 0 0 1 7.5 4h9A2.5 2.5 0 0 1 19 6.5v6a2.5 2.5 0 0 1-2.5 2.5H9L5 18.5Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M9.5 8.3a2.5 2.5 0 1 1 3.2 2.4c-.4.1-.7.5-.7.9" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            </span>
            <span>
                <span class="stat-label">Cuestionarios pendientes</span>
                <span class="stat-value">{{ $pendingQuestionnaires->sum() }}</span>
            </span>
        </div>
    </section>

    <section class="panel-card reveal" style="--i:4" aria-labelledby="profiles-title">
        <div class="panel-head">
            <div>
                <h2 class="panel-card-title" id="profiles-title">Perfiles educativos</h2>
                <p class="panel-card-desc">Ingresa al perfil del estudiante o consulta su progreso, rutina, tareas y profesionales.</p>
            </div>
            <a class="btn-new" href="{{ route('child-profiles.create') }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg>
                {{ $totalProfiles === 0 ? 'Crear primer perfil' : 'Crear otro perfil' }}
            </a>
        </div>

        @if ($totalProfiles > 0)
            @include('partials.dashboard-search', ['professionalSearch' => false])
            <p class="result-count" role="status">
                @if (array_filter($filters ?? []))
                    Mostrando <strong>{{ $profiles->count() }}</strong> de {{ $totalProfiles }} {{ $totalProfiles === 1 ? 'estudiante' : 'estudiantes' }}
                @else
                    <strong>{{ $totalProfiles }}</strong> {{ $totalProfiles === 1 ? 'estudiante' : 'estudiantes' }}
                @endif
            </p>
        @endif

        @if ($totalProfiles === 0)
            <div class="empty-state">
                <strong>Todavía no tienes perfiles registrados.</strong>
                Crea el primero para comenzar.
            </div>
        @elseif ($profiles->isEmpty())
            <div class="empty-state">
                <strong>Ningún estudiante coincide con la búsqueda.</strong>
                Revisa el nombre o la edad, o <a href="{{ route('dashboard') }}">quita los filtros</a>.
            </div>
        @else
            <div class="profiles-list">
                @foreach ($profiles as $profile)
                    @php $avatar = $avatars[$profile->id] ?? $profile->student_avatar ?? 'fox'; @endphp
                    <article class="profile-card profile-card--{{ $profile->ageGroup() }} reveal" style="--i:{{ min($loop->index, 8) }}" aria-labelledby="profile-{{ $profile->id }}">
                        <div class="profile-header">
                            <span class="profile-avatar" aria-hidden="true"><x-student-avatar :type="$avatar" size="50" /></span>
                            <div class="profile-identity">
                                <strong class="profile-name" id="profile-{{ $profile->id }}">{{ $profile->name }}</strong>
                                <span class="profile-age">{{ $profile->age }} años</span>
                                <span class="stage-badge">{{ $profile->ageGroupLabel() }}</span>
                            </div>
                        </div>

                        @if ($profile->autonomous_at)
                            <a class="btn-enter" href="{{ route('student.own', $profile) }}">
                                Ingresar al perfil
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </a>
                        @else
                            <form method="POST" action="{{ route('student.start', $profile) }}" style="margin:0">
                                @csrf
                                <button class="btn-enter" type="submit">
                                    Ingresar al perfil
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                </button>
                            </form>
                        @endif

                        <nav class="profile-actions" aria-label="Acciones de {{ $profile->name }}">
                            <a href="{{ route('child-profiles.progress', $profile) }}">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 20h16M7 16v-4M12 16V8M17 16v-7" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                                Ver progreso
                            </a>
                            @if ($routinesAvailable)
                                <a href="{{ route('child-profiles.routine', $profile) }}">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="4" y="5" width="16" height="15" rx="2.5" stroke="currentColor" stroke-width="2"/><path d="M8 3v4M16 3v4M4 10h16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                                    Rutina semanal
                                </a>
                            @endif
                            @if ($questionnaireResponsesAvailable)
                                <a href="{{ route('assigned-questionnaires.index', $profile) }}">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="5" y="3.5" width="14" height="17" rx="2.5" stroke="currentColor" stroke-width="2"/><path d="M9 9h6M9 13h6M9 17h3" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                                    Cuestionarios asignados
                                    @if ($pendingQuestionnaires->get($profile->id, 0) > 0)
                                        <span class="pending-badge" aria-label="{{ $pendingQuestionnaires->get($profile->id) }} pendientes">{{ $pendingQuestionnaires->get($profile->id) }}</span>
                                    @endif
                                </a>
                            @endif
                            @if ($activityAssignmentsAvailable)
                                <a href="{{ route('activity-assignments.index', $profile) }}">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m9 11 2 2 4-4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><rect x="4" y="4" width="16" height="16" rx="3" stroke="currentColor" stroke-width="2"/></svg>
                                    Actividades asignadas
                                    @if ($pendingActivities->get($profile->id, 0) > 0)
                                        <span class="pending-badge" aria-label="{{ $pendingActivities->get($profile->id) }} pendientes">{{ $pendingActivities->get($profile->id) }}</span>
                                    @endif
                                </a>
                            @endif
                            <a href="{{ route('child-profiles.professionals', $profile) }}">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8" r="3.5" stroke="currentColor" stroke-width="2"/><path d="M5 20a7 7 0 0 1 14 0" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path d="M12 14.5v3M10.5 16h3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                                Profesionales
                            </a>
                            <a href="{{ route('child-profiles.edit', $profile) }}">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M14.5 5.5 18.5 9.5M4 20l1-4.5L15.8 4.7a1.8 1.8 0 0 1 2.5 0l1 1a1.8 1.8 0 0 1 0 2.5L8.5 19 4 20Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>
                                Editar perfil
                            </a>
                        </nav>

                        <div class="profile-footer">
                            <a class="btn-danger" href="{{ route('child-profiles.delete', $profile) }}">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 7h14M10 7V5h4v2M7 7l1 13h8l1-13" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                Eliminar perfil
                            </a>
                        </div>
                    </article>
                @endforeach
                <a class="add-tile reveal" style="--i:{{ min($profiles->count(), 8) }}" href="{{ route('child-profiles.create') }}">
                    <span aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg></span>
                    <span>Añadir otro estudiante</span>
                </a>
            </div>
        @endif
    </section>

    @if (\App\Services\StudentAutonomy::available())
        <section class="panel-card reveal" style="--i:5" aria-labelledby="settings-title">
            <h2 class="panel-card-title" id="settings-title">Configuración y privacidad</h2>
            <p class="panel-card-desc" style="margin-bottom:14px">Opciones avanzadas relacionadas con la gestión y privacidad de los perfiles.</p>
            <a class="settings-link" href="{{ route('student.autonomy') }}">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="8.5" stroke="currentColor" stroke-width="2"/><path d="M12 7.5V12l3 2" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Solicitudes de autonomía a los 18 años
            </a>
        </section>
    @endif

    @if (\App\Models\EducationalGameAttempt::available())
        @php
            $gameDescriptions = [
                'attention-dogs' => 'Búsqueda visual y secuencias de objetos.',
                'spot-differences' => 'Compara dos escenas y marca los cambios.',
                'memory-pairs' => 'Voltea cartas y encuentra las parejas.',
                'reading-story' => 'Historias, vocabulario y reconstrucción de relatos.',
                'word-search' => 'Encuentra palabras arrastrando o con el teclado.',
                'word-guess' => 'Descubre la palabra escondida letra a letra.',
            ];
        @endphp
        <section class="panel-card reveal" style="--i:6" aria-labelledby="games-title">
            <h2 class="panel-card-title" id="games-title">Juegos de Lúmina</h2>
            <p class="panel-card-desc" style="margin-bottom:16px">Seis juegos educativos de atención, memoria y lectura, con {{ \App\Services\EducationalLevels::MAX_LEVEL }} niveles cada uno y contenido adaptado a la etapa de cada estudiante.</p>
            <div class="games-grid">
                @foreach (['attention-dogs'=>'attention', 'spot-differences'=>'differences', 'memory-pairs'=>'memory',
                    'reading-story'=>'reading', 'word-search'=>'word-search', 'word-guess'=>'hangman'] as $game => $cover)
                    @php $image = \App\Services\LuminaAssets::path('game-cover-'.$cover, 'full'); @endphp
                    <article class="game-card">
                        @if ($image)<img src="{{ asset($image) }}" alt="" width="800" height="500" loading="lazy">@endif
                        <div class="game-card-body">
                            <h3 class="game-card-name">{{ \App\Services\ActivityCatalog::ITEMS[$game]['area'] }}</h3>
                            <p class="game-card-desc">{{ $gameDescriptions[$game] }}</p>
                            <span class="game-card-meta">{{ \App\Services\EducationalLevels::MAX_LEVEL }} niveles</span>
                        </div>
                    </article>
                @endforeach
            </div>
            <p class="next-hint">Para jugar y guardar resultados, ingresa al perfil del estudiante y abre sus juegos desde su panel.</p>
        </section>
    @endif
</main>
    @include('partials.foxy-widget')
</body>
</html>
