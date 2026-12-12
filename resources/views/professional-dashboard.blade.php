<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel profesional | Lúmina</title>
    @include('partials.color-mode')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:opsz,wght@6..12,400;6..12,600;6..12,700;6..12,800;6..12,900&display=swap" rel="stylesheet">
    <style>
        :root {
            --pine: #176B5B; --pine-dark: #105446; --pine-light: #e6f4ef;
            --forest: #172522; --amber: #D99A45; --amber-soft: #FFF3D9;
            --ink: #25342F; --muted: #53635b; --surface: #ffffff; --surface-2: #FAFAF7;
            --success: #147457; --success-soft: #e8f7f1; --warn: #8a5a00; --warn-soft: #fff8df;
            --border: #D7DED4; --border-soft: #E8EDE5; --bg: #F7F6F0;
            --shadow-sm: 0 2px 8px rgba(23,37,34,.07); --shadow-md: 0 14px 34px rgba(23,37,34,.12);
            --ease: cubic-bezier(.25,.46,.45,.94); --spring: cubic-bezier(.34,1.56,.64,1);
        }
        [data-color-mode=dark] {
            color-scheme: dark;
            --bg: #172522; --ink: #f2f7f4; --muted: #a8c5ba; --surface: #1d3330; --surface-2: #203a35;
            --border: #3d5c50; --border-soft: #2d4a3d; --pine-light: #1f4339; --pine-dark: #9bd7c2;
            --success: #7ecbab; --success-soft: #1a3028; --warn: #f3ca8c; --warn-soft: #2a2010; --amber-soft: #3a2c12;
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

        .alert-success { margin-bottom: 22px; padding: 14px 18px; border: 1px solid #9ed8b8; border-radius: 14px; color: #146c43; background: #e9f8f0; font-weight: 700; }
        [data-color-mode=dark] .alert-success { background: #1a3028; border-color: #2e5c48; color: #7ecbab; }

        .card {
            margin-bottom: 22px; padding: 24px; border: 1px solid var(--border-soft); border-radius: 22px;
            background: var(--surface); box-shadow: var(--shadow-sm);
        }
        .card-title { margin-bottom: 4px; font-size: 1.2rem; font-weight: 900; letter-spacing: -.02em; }
        .card-desc { margin: 0; color: var(--muted); font-size: .9rem; line-height: 1.55; }

        /* ─── Identidad profesional ─── */
        .pro-hero {
            position: relative; overflow: hidden; display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(260px, 1fr); gap: 26px;
            background: linear-gradient(135deg, color-mix(in srgb, var(--pine-light) 85%, var(--surface)) 0%, var(--surface) 62%);
        }
        .pro-hero::before {
            content: ''; position: absolute; top: -90px; left: -90px; width: 260px; height: 260px; border-radius: 50%;
            background: color-mix(in srgb, var(--pine) 16%, transparent); filter: blur(50px); pointer-events: none;
        }
        .pro-identity { position: relative; display: flex; gap: 20px; align-items: flex-start; min-width: 0; }
        .pro-photo-frame {
            display: grid; place-items: center; width: 96px; height: 96px; flex-shrink: 0; overflow: hidden; border-radius: 50%;
            background: var(--surface); box-shadow: 0 0 0 4px var(--surface), 0 0 0 6px var(--pine), var(--shadow-md);
        }
        .pro-photo-frame :is(img, svg) { width: 100%; height: 100%; object-fit: cover; }
        .pro-eyebrow { margin-bottom: 4px; color: var(--pine); font-size: .74rem; font-weight: 900; letter-spacing: .08em; text-transform: uppercase; }
        [data-color-mode=dark] .pro-eyebrow { color: #8fd3bd; }
        .pro-identity h1 { margin-bottom: 6px; font-size: clamp(1.6rem, 3.6vw, 2.3rem); font-weight: 900; letter-spacing: -.035em; overflow-wrap: anywhere; }
        .pro-specialty { margin-bottom: 10px; color: var(--ink); font-weight: 800; }
        .pro-specialty span { color: var(--muted); font-weight: 700; }
        .pro-bio { max-width: 58ch; margin: 10px 0 0; color: var(--muted); font-size: .92rem; line-height: 1.6; }
        .pro-tags { display: flex; flex-wrap: wrap; gap: 6px; }
        .verify-badge { display: inline-flex; align-items: center; gap: 6px; padding: 5px 11px; border-radius: 999px; font-size: .78rem; font-weight: 900; }
        .verify-badge--ok { background: var(--success-soft); color: var(--success); }
        .verify-badge--pending { background: var(--warn-soft); color: var(--warn); }
        .tag { display: inline-flex; align-items: center; padding: 5px 11px; border-radius: 999px; background: var(--surface-2); border: 1px solid var(--border-soft); color: var(--muted); font-size: .78rem; font-weight: 800; }

        .pro-side { position: relative; display: grid; align-content: start; gap: 12px; padding: 16px; border: 1px solid var(--border-soft); border-radius: 18px; background: var(--surface); }
        .pro-side [data-public-id-copy] label { display: block; margin-bottom: 6px; color: var(--muted); font-size: .76rem; font-weight: 900; letter-spacing: .04em; text-transform: uppercase; }
        .pro-side .public-id-row { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 8px; }
        .pro-side .public-id-row input {
            min-height: 44px; width: 100%; padding: 8px 12px; border: 1px solid var(--border); border-radius: 12px;
            background: var(--surface-2); color: var(--ink); font: 700 .95rem ui-monospace, SFMono-Regular, Consolas, monospace; letter-spacing: .04em;
        }
        .pro-side .public-id-row button {
            min-height: 44px; padding: 8px 14px; border: 0; border-radius: 12px; background: #105446; color: #fff;
            font: inherit; font-size: .86rem; font-weight: 900; cursor: pointer; transition: background .18s var(--ease), transform .18s var(--ease);
        }
        .pro-side .public-id-row button:hover { background: #0c4337; transform: translateY(-1px); }
        .pro-side .public-id-row button[hidden] { display: none; }
        .pro-side .public-id-feedback { min-height: 1.3em; margin: 6px 0 0; color: var(--success); font-size: .82rem; font-weight: 800; }
        .pro-side dl { display: grid; gap: 8px; margin: 0; }
        .pro-side dl div { display: flex; justify-content: space-between; gap: 10px; padding-top: 8px; border-top: 1px solid var(--border-soft); font-size: .86rem; }
        .pro-side dt { color: var(--muted); font-weight: 700; }
        .pro-side dd { margin: 0; font-weight: 800; text-align: end; overflow-wrap: anywhere; }
        .btn-outline {
            display: inline-flex; align-items: center; justify-content: center; gap: 7px; min-height: 44px; padding: 9px 14px;
            border: 1px solid var(--border); border-radius: 12px; color: var(--ink); font-size: .88rem; font-weight: 800;
            transition: border-color .18s var(--ease), background .18s var(--ease), color .18s var(--ease);
        }
        .btn-outline:hover { border-color: var(--pine); background: var(--pine-light); color: var(--pine-dark); }

        /* ─── Resumen ─── */
        .stats-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 220px), 1fr)); gap: 14px; margin-bottom: 22px; }
        .stat-card { display: flex; align-items: center; gap: 14px; padding: 16px 18px; border: 1px solid var(--border-soft); border-radius: 18px; background: var(--surface); box-shadow: var(--shadow-sm); }
        a.stat-card { transition: border-color .18s var(--ease), transform .18s var(--ease); }
        a.stat-card:hover { border-color: var(--pine); transform: translateY(-2px); }
        .stat-icon { display: grid; place-items: center; width: 46px; height: 46px; flex-shrink: 0; border-radius: 14px; background: var(--pine-light); color: var(--pine-dark); }
        .stat-icon--warn { background: var(--warn-soft); color: var(--warn); }
        .stat-label { display: block; color: var(--muted); font-size: .82rem; font-weight: 700; }
        .stat-value { font-size: 1.5rem; font-weight: 900; line-height: 1.1; font-variant-numeric: tabular-nums; }
        .stat-link { font-size: .98rem; font-weight: 900; color: var(--pine-dark); }

        /* ─── Estudiantes ─── */
        .section-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; flex-wrap: wrap; margin-bottom: 16px; }
        .result-count { margin: 0 0 14px; color: var(--muted); font-size: .86rem; font-weight: 700; }
        .result-count strong { color: var(--ink); }
        .consented-profiles { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 320px), 1fr)); gap: 14px; }
        .cp-card {
            display: grid; gap: 14px; padding: 16px; border: 1px solid var(--border-soft); border-radius: 18px; background: var(--surface-2);
            transition: transform .22s var(--ease), box-shadow .22s var(--ease), border-color .22s var(--ease);
        }
        .cp-card:hover { transform: translateY(-3px); box-shadow: var(--shadow-md); border-color: color-mix(in srgb, var(--pine) 45%, var(--border-soft)); }
        .cp-card:focus-within { border-color: var(--pine); box-shadow: 0 0 0 3px color-mix(in srgb, var(--pine) 22%, transparent), var(--shadow-md); }
        .cp-header { display: flex; align-items: center; gap: 12px; }
        .cp-avatar { display: grid; place-items: center; width: 52px; height: 52px; flex-shrink: 0; overflow: hidden; border-radius: 50%; background: var(--surface); box-shadow: 0 0 0 3px var(--pine-light); }
        .cp-avatar svg, .cp-avatar img { width: 46px; height: 46px; }
        .cp-name { display: block; margin-bottom: 2px; font-size: 1.02rem; font-weight: 900; overflow-wrap: anywhere; }
        .cp-meta { color: var(--muted); font-size: .84rem; font-weight: 700; }
        .cp-actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .btn-progress, .btn-msg {
            display: inline-flex; align-items: center; justify-content: center; gap: 7px; min-height: 42px; padding: 9px 13px; border-radius: 11px;
            font-size: .84rem; font-weight: 800; transition: background .18s var(--ease), transform .18s var(--ease), border-color .18s var(--ease), color .18s var(--ease);
        }
        .btn-progress { flex: 1 1 100%; background: #105446; color: #fff; }
        .btn-progress:hover { background: #0c4337; transform: translateY(-1px); }
        [data-color-mode=dark] .btn-progress { background: #2a9d84; color: #0d1a17; }
        [data-color-mode=dark] .btn-progress:hover { background: #3cb397; }
        .btn-msg { flex: 1 1 0; border: 1px solid var(--border); background: var(--surface); color: var(--ink); white-space: nowrap; }
        .btn-msg:hover { border-color: var(--pine); color: var(--pine-dark); background: var(--pine-light); }
        .btn-msg svg { color: var(--pine-dark); }
        .empty-state { padding: 28px 20px; border: 2px dashed var(--border); border-radius: 18px; color: var(--muted); line-height: 1.65; text-align: center; }
        .empty-state strong { display: block; margin-bottom: 4px; color: var(--ink); }
        .empty-state a { color: var(--pine-dark); font-weight: 800; text-decoration: underline; }

        /* ─── Cuestionarios ─── */
        .q-cta { display: flex; align-items: center; justify-content: space-between; gap: 22px; flex-wrap: wrap; }
        .btn-q {
            display: inline-flex; align-items: center; gap: 8px; min-height: 46px; padding: 11px 18px; border-radius: 12px;
            background: #105446; color: #fff; font-weight: 900; font-size: .9rem; white-space: nowrap;
            transition: background .18s var(--ease), transform .18s var(--ease);
        }
        .btn-q:hover { background: #0c4337; transform: translateY(-1px); }
        .btn-q svg { transition: transform .2s var(--ease); }
        .btn-q:hover svg { transform: translateX(3px); }

        .privacy-note { padding: 15px 18px; border-left: 3px solid var(--pine); border-radius: 13px; background: var(--pine-light); color: var(--pine-dark); font-size: .9rem; line-height: 1.6; }

        @media (max-width: 860px) { .pro-hero { grid-template-columns: 1fr; } }
        @media (max-width: 520px) {
            .container { width: calc(100% - 24px); padding-top: 22px; }
            .card { padding: 18px 14px; border-radius: 18px; }
            .pro-identity { flex-direction: column; align-items: center; text-align: center; }
            .pro-tags { justify-content: center; }
            .pro-photo-frame { width: 84px; height: 84px; }
            .btn-q { width: 100%; justify-content: center; }
            .btn-msg { flex-basis: 100%; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation: none !important; transition-duration: .01ms !important; }
        }
    </style>
</head>

<body>
@include('partials.dashboard-background', ['backgroundOwner' => auth()->user()])
@include('partials.dashboard-nav')
@php
    $proPreferences = \App\Services\DashboardPreferences::read(auth()->user());
    $authorizedTotal = $professional->childProfiles->count();
@endphp
<main class="container">
    @include('partials.consent-guard')

    @if (session('success'))
        <div class="alert-success" role="status">{{ session('success') }}</div>
    @endif

    <section class="card pro-hero reveal" aria-labelledby="pro-title">
        <div class="pro-identity">
            <span class="pro-photo-frame">
                @if ($hasPhoto)
                    <img class="pro-photo" src="{{ route('professional.profile.photo.show') }}" alt="Fotografía profesional">
                @else
                    <x-student-avatar :type="$proPreferences['avatar'] ?? 'owl'" size="96" />
                @endif
            </span>
            <div>
                <p class="pro-eyebrow">Panel profesional</p>
                <h1 id="pro-title">Bienvenido, {{ $proPreferences['nickname'] ?? auth()->user()->name }}</h1>
                @if ($professional->specialty)
                    <p class="pro-specialty">{{ $professional->specialty }}
                        @if ($professional->years_experience)<span> · {{ $professional->years_experience }} años de experiencia</span>@endif
                    </p>
                @endif
                <div class="pro-tags">
                    @if ($professional->verified)
                        <span class="verify-badge verify-badge--ok" data-verified="true">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            Perfil verificado
                        </span>
                    @else
                        <span class="verify-badge verify-badge--pending profile-verification" data-verified="false">{{ $professional->verificationLabel() }}</span>
                    @endif
                    @unless ($hasPhoto)
                        <span class="tag">Sin fotografía · no apareces en la búsqueda</span>
                    @endunless
                </div>
                @if ($professional->biography)
                    <p class="pro-bio">{{ \Illuminate\Support\Str::limit($professional->biography, 220) }}</p>
                @endif
            </div>
        </div>

        <aside class="pro-side" aria-label="Datos del perfil profesional">
            @if ($professional->public_id)
                @include('partials.public-id')
            @endif
            <dl>
                @if ($professional->license_number)
                    <div><dt>Matrícula</dt><dd>{{ $professional->license_number }}</dd></div>
                @endif
                @if ($professional->years_experience)
                    <div><dt>Experiencia</dt><dd>{{ $professional->years_experience }} años</dd></div>
                @endif
            </dl>
            <a class="btn-outline" href="{{ route('professional.profile.edit') }}">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M14.5 5.5 18.5 9.5M4 20l1-4.5L15.8 4.7a1.8 1.8 0 0 1 2.5 0l1 1a1.8 1.8 0 0 1 0 2.5L8.5 19 4 20Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>
                Editar perfil y verificación
            </a>
        </aside>
    </section>

    <section class="stats-row" aria-label="Resumen">
        <div class="stat-card reveal" style="--i:1">
            <span class="stat-icon" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none"><circle cx="9" cy="8.5" r="3.5" stroke="currentColor" stroke-width="2"/><path d="M3 19.5a6 6 0 0 1 12 0M16 5.5a3.5 3.5 0 0 1 0 6.5M18.5 14a6 6 0 0 1 2.5 5.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></span>
            <span><span class="stat-label">Estudiantes autorizados</span><span class="stat-value">{{ $authorizedTotal }}</span></span>
        </div>
        @if ($pendingActivities !== null)
            <div class="stat-card reveal" style="--i:2">
                <span class="stat-icon stat-icon--warn" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none"><rect x="5" y="4" width="14" height="17" rx="2.5" stroke="currentColor" stroke-width="2"/><path d="M9 4V3h6v1M9 11l2 2 4-4M9 17h6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                <span><span class="stat-label">Actividades asignadas pendientes</span><span class="stat-value">{{ $pendingActivities }}</span></span>
            </div>
        @endif
        @if ($consentsAvailable)
            <a class="stat-card reveal" style="--i:3" href="{{ route('professional.invitations') }}">
                <span class="stat-icon" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="M16 19v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 17.5V19" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><circle cx="10" cy="8" r="3.5" stroke="currentColor" stroke-width="2"/><path d="M19 8v6M16 11h6" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></span>
                <span><span class="stat-label">Acompañamiento</span><span class="stat-link">Revisar solicitudes →</span></span>
            </a>
        @endif
    </section>

    <section class="card reveal" style="--i:4" aria-labelledby="students-title">
        <div class="section-head">
            <div>
                <h2 class="card-title" id="students-title">Estudiantes autorizados</h2>
                <p class="card-desc">Solo aparecen los perfiles cuyo tutor te concedió acceso vigente.</p>
            </div>
        </div>

        @if ($authorizedTotal > 0)
            @include('partials.dashboard-search', ['professionalSearch' => true])
            <p class="result-count" role="status">
                @if (array_filter($filters ?? []))
                    Mostrando <strong>{{ $profiles->count() }}</strong> de {{ $authorizedTotal }} {{ $authorizedTotal === 1 ? 'estudiante' : 'estudiantes' }}
                @else
                    <strong>{{ $authorizedTotal }}</strong> {{ $authorizedTotal === 1 ? 'estudiante autorizado' : 'estudiantes autorizados' }}
                @endif
            </p>
        @endif

        @if ($authorizedTotal === 0)
            <div class="empty-state">
                <strong>Todavía no tienes perfiles infantiles autorizados.</strong>
                El tutor debe autorizar tu acceso desde el perfil del estudiante usando tu identificador público.
            </div>
        @elseif ($profiles->isEmpty())
            <div class="empty-state">
                <strong>Ningún estudiante coincide con la búsqueda.</strong>
                Revisa el nombre, la edad o el tutor, o <a href="{{ route('professional.dashboard') }}">quita los filtros</a>.
            </div>
        @else
            <div class="consented-profiles">
                @foreach ($profiles as $profile)
                    <article class="cp-card reveal" style="--i:{{ min($loop->index, 8) }}" aria-labelledby="cp-{{ $profile->id }}">
                        <div class="cp-header">
                            <span class="cp-avatar" aria-hidden="true"><x-student-avatar :type="$avatars[$profile->id] ?? $profile->student_avatar ?? 'fox'" size="46" /></span>
                            <div>
                                <strong class="cp-name" id="cp-{{ $profile->id }}">{{ $profile->name }}</strong>
                                <span class="cp-meta">{{ $profile->age }} años · Tutor: {{ $profile->user->name }}</span>
                            </div>
                        </div>
                        <div class="cp-actions">
                            <a class="btn-progress" href="{{ route('professional.child-profiles.progress', $profile) }}">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 20h16M7 16v-4M12 16V8M17 16v-7" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>
                                Consultar progreso
                            </a>
                            @if ($professional->verified && \App\Models\ActivityAssignment::available())
                                <a class="btn-msg" href="{{ route('professional.child-profiles.progress', $profile) }}#asignar-actividad">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="3" stroke="currentColor" stroke-width="2"/><path d="M12 8.5v7M8.5 12h7" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                                    Asignar actividades
                                </a>
                            @endif
                            @if ($threads->has($profile->id))
                                <a class="btn-msg" href="{{ route('educational-messages.show', $threads->get($profile->id)) }}">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 6.5A2.5 2.5 0 0 1 6.5 4h11A2.5 2.5 0 0 1 20 6.5v8a2.5 2.5 0 0 1-2.5 2.5H10l-4.5 3.5V17A1.5 1.5 0 0 1 4 15.5v-9Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>
                                    Mensajes
                                </a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <section class="card q-cta reveal" style="--i:5" aria-labelledby="q-title">
        <div>
            <h2 class="card-title" id="q-title">Cuestionarios educativos</h2>
            <p class="card-desc">Crea, publica y asigna cuestionarios para acompañar el proceso educativo de las familias autorizadas.</p>
        </div>
        <a class="btn-q" href="{{ route('professional.questionnaires.index') }}">
            Administrar cuestionarios
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </a>
    </section>

    <aside class="privacy-note">
        La información mostrada tiene una finalidad educativa y descriptiva.
        No reemplaza una evaluación clínica ni constituye un diagnóstico.
    </aside>
</main>
    @include('partials.foxy-widget')
</body>
</html>
