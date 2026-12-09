@extends('auth.layout')

@section('title', 'Administración')

@section('content')
<style>
    /* ─── ADMIN LAYOUT OVERRIDE ─── */
    body.lumina-auth {
        display: block;
        padding: 0;
        min-height: 100vh;
        background: #F7F6F0;
    }

    /* ─── ADMIN TOPBAR ─── */
    .admin-bar {
        position: sticky; top: 0; z-index: 50;
        background: rgba(247,246,240,.96);
        border-bottom: 1px solid #D7DED4;
        backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px);
    }
    .admin-bar-inner {
        width: min(1100px, calc(100% - 32px)); margin: 0 auto;
        display: flex; align-items: center; gap: 12px; min-height: 64px;
    }
    .admin-brand {
        display: inline-flex; align-items: center; gap: 10px;
        font-size: 1.1rem; font-weight: 800; letter-spacing: -.04em;
        color: #25342F; text-decoration: none; flex-shrink: 0;
    }
    .admin-brand-mark {
        width: 32px; height: 32px; border-radius: 9px;
        background: #176B5B; display: grid; place-items: center; color: white;
    }
    .admin-label {
        font-size: .78rem; font-weight: 800; color: #53635b;
        letter-spacing: .07em; text-transform: uppercase;
        padding: 4px 10px; border-radius: 999px;
        background: #e6f4ef; border: 1px solid #c5e4d8;
    }
    .admin-nav-links { display: flex; gap: 2px; margin-left: auto; }
    .admin-nav-link {
        padding: 7px 12px; border-radius: 9px; color: #53635b;
        font-size: .88rem; font-weight: 600; text-decoration: none;
        transition: all .15s;
    }
    .admin-nav-link:hover { color: #105446; background: #e6f4ef; }
    .admin-nav-actions { display: flex; align-items: center; gap: 8px; margin-left: auto; }
    .admin-btn-sec {
        padding: 7px 14px; border-radius: 9px;
        border: 1px solid #D7DED4; background: white;
        color: #25342F; font-size: .87rem; font-weight: 600;
        text-decoration: none; transition: all .15s;
    }
    .admin-btn-sec:hover { border-color: #176B5B; color: #105446; }
    .admin-logout-btn {
        padding: 8px 14px; border-radius: 9px;
        background: #176B5B; color: white; border: none;
        font-size: .88rem; font-weight: 700; cursor: pointer; font-family: inherit;
        transition: background .15s;
    }
    .admin-logout-btn:hover { background: #105446; }
    .admin-logout-form { margin: 0; }

    /* ─── MAIN CONTAINER ─── */
    .lumina-auth .security-layout {
        width: min(1100px, calc(100% - 32px)) !important;
        max-width: none !important;
        margin: 32px auto 72px !important;
        gap: 20px;
        padding: 0 !important;
    }

    /* ─── PAGE HEADER ─── */
    .admin-page-header {
        display: flex; align-items: center; justify-content: space-between;
        gap: 16px; padding-bottom: 20px;
        border-bottom: 2px solid #D7DED4;
    }
    .admin-page-header h1 {
        font-size: 1.9rem; font-weight: 800; letter-spacing: -.04em;
        color: #25342F; margin: 0;
    }

    /* ─── STATUS MESSAGES ─── */
    .admin-success {
        padding: 14px 18px; border-radius: 13px;
        border: 1px solid #9ed8b8; background: #e9f8f0;
        color: #146c43; font-weight: 600;
    }
    .admin-error { padding: 14px 18px; border-radius: 13px; border: 1px solid #f5c5bd; background: #fff4f2; color: #9a2f27; font-weight: 600; }
    .admin-notice {
        padding: 14px 18px; border-radius: 13px;
        border-left: 3px solid #D99A45; background: #FFF3D9;
        color: #9a6700; font-size: .95rem;
    }

    /* ─── CARD OVERRIDES ─── */
    .lumina-auth .security-layout .card {
        width: 100% !important;
        padding: 28px 30px !important;
        border-radius: 20px;
        border: 1px solid #E8EDE5;
        box-shadow: 0 2px 8px rgba(23,37,34,.06);
    }
    .lumina-auth .security-layout .card h2 {
        font-size: 1.1rem; font-weight: 800; color: #25342F;
        margin: 0 0 18px; padding-bottom: 14px;
        border-bottom: 1px solid #E8EDE5;
    }

    /* ─── STAT BAR ─── */
    .admin-counts {
        display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 20px;
    }
    .admin-count-chip {
        padding: 6px 14px; border-radius: 999px;
        background: #e6f4ef; color: #105446;
        font-size: .88rem; font-weight: 700;
        border: 1px solid #c5e4d8;
    }

    /* ─── USER LIST ─── */
    .admin-list { list-style: none; padding: 0; margin: 0; display: grid; gap: 10px; }
    .admin-list li {
        padding: 14px 16px; border-radius: 13px;
        background: #FAFAF8; border: 1px solid #E8EDE5;
        display: grid; gap: 8px;
    }
    .admin-list .user-meta {
        font-size: .9rem; color: #25342F; margin: 0; line-height: 1.5;
    }
    .admin-list .user-actions { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }

    /* ─── REVIEW ITEM ─── */
    .review-item {
        padding: 14px 16px; border-radius: 13px;
        background: #FFF8DF; border: 1px solid #f0dea8;
        margin-bottom: 12px; display: grid; gap: 10px;
    }
    .review-meta { font-size: .9rem; color: #25342F; margin: 0; }
    .review-actions { display: flex; flex-wrap: wrap; gap: 8px; }

    /* ─── CATALOG FIELDSETS ─── */
    .lumina-auth .security-layout fieldset {
        border: 1px solid #E8EDE5; border-radius: 13px;
        padding: 16px 18px; margin-bottom: 14px;
    }
    .lumina-auth .security-layout fieldset legend {
        font-weight: 800; padding: 0 6px; font-size: .95rem; color: #25342F;
    }
    .lumina-auth .security-layout fieldset label { display: block; margin-bottom: 8px; font-size: .9rem; }
    .lumina-auth .security-layout fieldset input[type=text],
    .lumina-auth .security-layout fieldset input[type=number] {
        display: inline-block; width: auto; min-width: 220px; margin-left: 6px;
        padding: 6px 10px; border-radius: 8px; border: 1px solid #829287;
        font: inherit; font-size: .9rem; background: white;
    }

    /* ─── INLINE FORMS ─── */
    .lumina-auth .security-layout > .card > form label { display: block; margin-bottom: 6px; font-size: .9rem; font-weight: 600; }
    .lumina-auth .security-layout > .card > form input:not([type=checkbox]):not([type=hidden]),
    .lumina-auth .security-layout > .card > form select {
        display: block; width: min(100%, 380px); margin-bottom: 12px;
        padding: 8px 12px; border-radius: 9px; border: 1px solid #829287;
        font: inherit; font-size: .9rem; background: white;
    }

    /* ─── DETAILS / SUMMARY ─── */
    .lumina-auth .security-layout details {
        margin-top: 8px;
    }
    .lumina-auth .security-layout details > summary {
        font-size: .9rem; color: #176B5B; font-weight: 700;
        cursor: pointer; padding: 4px 0; width: fit-content;
    }
    .lumina-auth .security-layout details > form {
        margin-top: 10px; padding: 16px 18px; border-radius: 12px;
        background: #F7F6F0; border: 1px solid #E8EDE5;
        display: grid; gap: 6px;
    }
    .lumina-auth .security-layout details label { display: block; font-size: .88rem; font-weight: 600; }
    .lumina-auth .security-layout details input,
    .lumina-auth .security-layout details select {
        display: inline-block; margin-left: 6px; padding: 6px 10px;
        border-radius: 8px; border: 1px solid #829287; font: inherit; font-size: .88rem;
    }

    /* ─── INCIDENT LIST ─── */
    .incident-list { list-style: none; padding: 0; margin: 14px 0 0; display: grid; gap: 8px; }
    .incident-list li {
        display: flex; align-items: center; justify-content: space-between; gap: 10px;
        padding: 10px 14px; border-radius: 10px;
        background: #FAFAF8; border: 1px solid #E8EDE5; font-size: .9rem;
    }

    /* ─── AUDIT LIST ─── */
    .audit-list { list-style: none; padding: 0; margin: 0; display: grid; gap: 6px; }
    .audit-list li {
        padding: 10px 14px; border-radius: 10px;
        background: #FAFAF8; border: 1px solid #E8EDE5;
        font-size: .88rem; color: #53635b; line-height: 1.5;
    }

    /* ─── ADMIN BUTTONS ─── */
    .lumina-auth .button-secondary {
        padding: 8px 16px !important; border-radius: 9px !important;
        min-height: unset !important; font-size: .88rem !important;
        background: white; color: #176B5B;
        border: 1px solid #D7DED4; font-weight: 700;
        transition: all .15s;
    }
    .lumina-auth .button-secondary:hover { background: #e6f4ef; border-color: #176B5B; }
    .lumina-auth .security-layout .card > form > button { width: auto !important; }

    /* ─── SECURITY LINK ─── */
    .admin-security-link {
        display: inline-flex; align-items: center; gap: 7px;
        padding: 10px 16px; border-radius: 11px; border: 1px solid #D7DED4;
        color: #25342F; font-size: .9rem; font-weight: 700;
        text-decoration: none; transition: all .15s;
    }
    .admin-security-link:hover { border-color: #176B5B; color: #105446; background: #e6f4ef; }

    /* ─── RESPONSIVE ─── */
    @media (max-width: 700px) {
        .admin-nav-links { display: none; }
        .admin-label { display: none; }
    }
    @media (prefers-reduced-motion: reduce) {
        * { transition: none !important; }
    }

    /* ─── DARK MODE ─── */
    [data-color-mode=dark] body.lumina-auth { background: #111c18; color: #dde8e3; }
    [data-color-mode=dark] .admin-bar { background: rgba(23,37,34,.96); border-color: #2e4740; }
    [data-color-mode=dark] .admin-brand { color: #dde8e3; }
    [data-color-mode=dark] .admin-label { background: #1a3028; border-color: #2e5c48; color: #7ecbab; }
    [data-color-mode=dark] .admin-nav-link { color: #9ab5aa; }
    [data-color-mode=dark] .admin-nav-link:hover { color: #a1dec9; background: rgba(23,107,91,.12); }
    [data-color-mode=dark] .admin-btn-sec { background: #1d3330; border-color: #2e4740; color: #dde8e3; }
    [data-color-mode=dark] .admin-btn-sec:hover { border-color: #176B5B; color: #7ecbab; background: #132d26; }
    [data-color-mode=dark] .admin-page-header { border-color: #2e4740; }
    [data-color-mode=dark] .admin-page-header h1 { color: #dde8e3; }
    [data-color-mode=dark] .admin-success { background: #1a3028; border-color: #2e5c48; color: #7ecbab; }
    [data-color-mode=dark] .admin-error { background: #2d1710; border-color: #7a2a1e; color: #f4a79e; }
    [data-color-mode=dark] .admin-notice { background: rgba(217,154,69,.12); border-left-color: #D99A45; color: #e8c97b; }
    [data-color-mode=dark] .lumina-auth .security-layout .card { background: #1d3330; border-color: #2e4740; }
    [data-color-mode=dark] .lumina-auth .security-layout .card h2 { color: #dde8e3; border-color: #2e4740; }
    [data-color-mode=dark] .admin-count-chip { background: rgba(23,107,91,.2); color: #7ecbab; border-color: rgba(23,107,91,.4); }
    [data-color-mode=dark] .admin-list li { background: #172522; border-color: #2e4740; }
    [data-color-mode=dark] .admin-list .user-meta { color: #dde8e3; }
    .security-layout { --admin-positive: #146c43; --admin-negative: #9a2f27; --admin-muted: #53635b; --admin-link: #176b5b; }
    [data-color-mode=dark] .security-layout { --admin-positive: #9bd7c2; --admin-negative: #ffb7ae; --admin-muted: #b6c9c0; --admin-link: #9bd7c2; }
    [data-color-mode=dark] .review-item { background: rgba(217,154,69,.08); border-color: rgba(217,154,69,.25); }
    [data-color-mode=dark] .review-meta { color: #dde8e3; }
    [data-color-mode=dark] .incident-list li { background: #172522; border-color: #2e4740; color: #dde8e3; }
    [data-color-mode=dark] .audit-list li { background: #172522; border-color: #2e4740; color: #9ab5aa; }
    [data-color-mode=dark] .lumina-auth .security-layout fieldset { border-color: #2e4740; }
    [data-color-mode=dark] .lumina-auth .security-layout fieldset legend { color: #dde8e3; }
    [data-color-mode=dark] .lumina-auth .security-layout fieldset input[type=text],
    [data-color-mode=dark] .lumina-auth .security-layout fieldset input[type=number] { background: #172522; border-color: #2e4740; color: #dde8e3; }
    [data-color-mode=dark] .lumina-auth .security-layout > .card > form input:not([type=checkbox]):not([type=hidden]),
    [data-color-mode=dark] .lumina-auth .security-layout > .card > form select { background: #172522; border-color: #2e4740; color: #dde8e3; }
    [data-color-mode=dark] .lumina-auth .security-layout details > form { background: #172522; border-color: #2e4740; }
    [data-color-mode=dark] .lumina-auth .security-layout details input,
    [data-color-mode=dark] .lumina-auth .security-layout details select { background: #172522; border-color: #2e4740; color: #dde8e3; }
    [data-color-mode=dark] .lumina-auth .button-secondary { background: #1d3330; border-color: #2e4740; color: #7ecbab; }
    [data-color-mode=dark] .lumina-auth .button-secondary:hover { background: #132d26; border-color: #176B5B; }
    [data-color-mode=dark] .admin-security-link { background: #1d3330; border-color: #2e4740; color: #dde8e3; }
    [data-color-mode=dark] .admin-security-link:hover { border-color: #176B5B; color: #7ecbab; background: #132d26; }
</style>

<header class="admin-bar">
    <div class="admin-bar-inner">
        <a class="admin-brand" href="{{ route('inicio') }}">
            <span class="admin-brand-mark" aria-hidden="true">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><circle cx="8" cy="4.5" r="2.5" fill="white" opacity=".95"/><path d="M2 13c0-3.3 2.7-6 6-6s6 2.7 6 6" stroke="white" stroke-width="1.6" stroke-linecap="round" fill="none" opacity=".8"/></svg>
            </span>
            <span>Lúmina</span>
        </a>
        <span class="admin-label">Admin</span>
        <nav class="admin-nav-links" aria-label="Administración">
            <a class="admin-nav-link" href="{{ route('admin.dashboard') }}" style="color:#105446;background:#e6f4ef">Panel</a>
            @if (\App\Models\EducationalLevelRevision::available())
                <a class="admin-nav-link" href="{{ route('admin.levels') }}">Niveles</a>
            @endif
            <a class="admin-nav-link" href="{{ route('foxy.show') }}">Foxy</a>
        </nav>
        <div class="admin-nav-actions">
            <a class="admin-btn-sec" href="{{ route('account.security') }}">Seguridad</a>
            <form class="admin-logout-form" method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="admin-logout-btn" type="submit">Cerrar sesión</button>
            </form>
        </div>
    </div>
</header>

<main class="security-layout">
    <div class="admin-page-header">
        <h1>Administración</h1>
    </div>

    @if (session('success'))
        <div class="admin-success" role="status">{{ session('success') }}</div>
    @endif
    @foreach ($errors->all() as $message)
        <div class="admin-error" role="alert">{{ $message }}</div>
    @endforeach
    @unless ($available)
        <div class="admin-notice">El esquema administrativo está pendiente de activación.</div>
    @endunless

    <section class="card">
        <h2>Cuentas</h2>
        <div class="admin-counts">
            <span class="admin-count-chip">{{ $counts['tutor'] ?? 0 }} familiares</span>
            <span class="admin-count-chip">{{ $counts['professional'] ?? 0 }} profesionales</span>
            <span class="admin-count-chip">{{ $counts['admin'] ?? 0 }} administradores</span>
        </div>
        <ul class="admin-list">
            @foreach ($users as $user)
                <li>
                    <p class="user-meta">
                        <strong>{{ $user->name }}</strong>
                        · {{ $user->email }}
                        · <span style="text-transform:capitalize">{{ $user->role }}</span>
                        · <span style="color:{{ $user->isSuspended() ? 'var(--admin-negative)' : 'var(--admin-positive)' }};font-weight:700">{{ $user->isSuspended() ? 'Suspendida' : 'Activa' }}</span>
                        <span style="color:var(--admin-muted);font-size:.82rem"> · #{{ $user->id }}</span>
                    </p>
                    @if ($available && !$user->isAdministrator())
                        <div class="user-actions">
                            <form method="POST" action="{{ route('admin.account', $user) }}">
                                @csrf
                                @method('PUT')
                                <button name="decision" value="{{ $user->isSuspended() ? 'restore' : 'suspend' }}" class="button-secondary">{{ $user->isSuspended() ? 'Reactivar cuenta' : 'Suspender cuenta' }}</button>
                            </form>
                            <details>
                                <summary>Cambiar rol de {{ $user->name }}</summary>
                                <form method="POST" action="{{ route('admin.account', $user) }}">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="decision" value="role">
                                    <label>Rol <select name="role"><option value="tutor">Tutor</option><option value="professional">Profesional</option></select></label>
                                    <label>Especialidad para el alta profesional <input name="specialty" maxlength="100"></label>
                                    <label>Matrícula para el alta profesional <input name="license_number" maxlength="80"></label>
                                    <button class="button-secondary">Guardar rol</button>
                                </form>
                            </details>
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
        @include('partials.family-pagination', ['pages' => $users->withQueryString()])
    </section>

    @if ($available)
        <section class="card">
            <h2>Verificación profesional</h2>
            @forelse ($reviews as $profile)
                <div class="review-item">
                    <p class="review-meta">
                        <strong>{{ $profile->public_id }}</strong>
                        · {{ $profile->specialty }}
                        · {{ $profile->license_number }}
                    </p>
                    <div class="review-actions">
                        <form method="POST" action="{{ route('admin.verify', $profile) }}">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="revision" value="{{ $profile->verificationRevision() }}">
                            <button class="button-secondary" name="decision" value="approve">Aprobar credenciales revisadas</button>
                            <button class="button-secondary" name="decision" value="reject">Rechazar</button>
                        </form>
                    </div>
                </div>
            @empty
                <p style="color:var(--admin-muted);font-size:.95rem;margin:0">No hay solicitudes pendientes.</p>
            @endforelse
            @include('partials.family-pagination', ['pages' => $reviews->withQueryString()])
        </section>

        <section class="card">
            <h2>Catálogo educativo</h2>
            @if (\App\Models\EducationalLevelRevision::available())
                <p style="margin-bottom:16px">
                    <a href="{{ route('admin.levels') }}" style="color:var(--admin-link);font-weight:700">
                        Administrar niveles y revisiones →
                    </a>
                </p>
            @endif
            @foreach ($catalog as $code => $activity)
                <form method="POST" action="{{ route('admin.activity', $code) }}">
                    @csrf
                    @method('PUT')
                    <fieldset>
                        <legend>{{ $activity['name'] }}</legend>
                        <input type="hidden" name="enabled" value="0">
                        <label><input type="checkbox" name="enabled" value="1" @checked((bool) ($settings->get($code)?->enabled ?? true))> Disponible para juego libre y nuevas asignaciones</label>
                        <label>Orientación educativa general <input name="guidance" value="{{ $settings->get($code)?->guidance }}" maxlength="240"></label>
                        <button class="button-secondary">Guardar actividad</button>
                    </fieldset>
                </form>
            @endforeach
        </section>

        @if (\App\Services\StudentAutonomy::available())
            <section class="card">
                <h2>Autonomía a los 18 años</h2>
                <p style="color:var(--admin-muted);font-size:.93rem;margin-bottom:16px">Habilita el traspaso únicamente tras verificar la edad, la identidad y la titularidad fuera de esta pantalla. Ambas cuentas deberán confirmar.</p>
                <form method="POST" action="{{ route('admin.autonomy.offer') }}">
                    @csrf
                    <label for="autonomy-profile">Referencia del perfil</label>
                    <input id="autonomy-profile" name="profile_id" inputmode="numeric" required>
                    <label for="autonomy-recipient">Número de la cuenta receptora</label>
                    <input id="autonomy-recipient" name="recipient_id" inputmode="numeric" required>
                    <label><input name="verified" type="checkbox" value="1" required> Verifiqué edad, identidad y titularidad.</label>
                    <button class="button-secondary">Habilitar confirmaciones</button>
                </form>
            </section>
        @endif

        <section class="card">
            <h2>Incidencias operativas</h2>
            <form method="POST" action="{{ route('admin.incident.open') }}">
                @csrf
                <label style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;font-weight:700;font-size:.9rem;margin-bottom:12px">
                    Categoría
                    <select name="category" style="padding:7px 10px;border-radius:9px;border:1px solid #829287;font:inherit;font-size:.9rem">
                        @foreach ($categories as $key => $label) <option value="{{ $key }}">{{ $label }}</option> @endforeach
                    </select>
                </label>
                <button class="button-secondary">Registrar incidencia</button>
            </form>
            <ul class="incident-list">
                @foreach ($incidents as $incident)
                    <li>
                        <span style="color:#53635b">{{ \Illuminate\Support\Carbon::parse($incident->created_at)->format('d/m/Y H:i') }} · <strong style="color:#25342F">{{ $categories[$incident->category] }}</strong> · <span style="color:{{ $incident->state === 'open' ? '#9a6700' : '#53635b' }}">{{ $incident->state === 'open' ? 'Abierta' : 'Cerrada' }}</span></span>
                        @if ($incident->state === 'open')
                            <form method="POST" action="{{ route('admin.incident.close', $incident->id) }}">
                                @csrf
                                @method('PUT')
                                <button class="button-secondary">Cerrar</button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
            @include('partials.family-pagination', ['pages' => $incidents->withQueryString()])
        </section>

        <section class="card">
            <h2>Auditoría administrativa</h2>
            <ul class="audit-list">
                @forelse ($audit as $event)
                    <li>
                        {{ \Illuminate\Support\Carbon::parse($event->created_at)->format('d/m/Y H:i') }}
                        · Cuenta <strong>{{ $event->actor_id ?? 'operativa' }}</strong>
                        · {{ $event->action }}
                        · <span style="color:#176B5B">{{ $event->subject }}</span>
                    </li>
                @empty
                    <li>Aún no hay operaciones registradas.</li>
                @endforelse
            </ul>
            @include('partials.family-pagination', ['pages' => $audit->withQueryString()])
        </section>
    @endif

    <a class="admin-security-link" href="{{ route('account.security') }}">
        <svg width="14" height="14" viewBox="0 0 14 14" fill="none" aria-hidden="true"><path d="M7 1l1.4 2.8 3.1.45-2.25 2.19.53 3.09L7 8.1l-2.78 1.46.53-3.09L2.5 4.25l3.1-.45L7 1z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/></svg>
        Seguridad de mi cuenta
    </a>
</main>
@endsection
