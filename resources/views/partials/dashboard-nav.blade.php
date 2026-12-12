@php
    $account = auth()->user();
    $isProfessional = $account->isProfessional();
    $menuProfile = \App\Services\DashboardPreferences::read($account);
    $logo = \App\Services\LuminaAssets::path('lumina-logo', 'full');
    $hasInbox = \App\Services\EducationalInbox::available();
    $counts = $hasInbox ? app(\App\Services\EducationalInbox::class)->unreadCounts($account)
        : ['notifications' => 0, 'message_threads' => 0, 'cursor' => 0];
    $navIdentity = $isProfessional ? $account->professionalProfile : null;
    $navPhoto = $hasPhoto ?? ($navIdentity && \App\Http\Controllers\ProfessionalPhotoController::hasPhoto($navIdentity));
    $navName = $menuProfile['nickname'] ?? $account->name;
    $navTemplates = $navIdentity?->verified && \App\Models\ProfessionalTemplate::available();
@endphp
<style>
    .lumina-dash-nav {
        --ldn-bg: rgba(255,253,247,.9); --ldn-solid: #fffdf7; --ldn-ink: #25342f; --ldn-muted: #53635b;
        --ldn-line: #d7ded4; --ldn-soft: #e6f4ef; --ldn-pine: #176b5b; --ldn-pine-dark: #105446; --ldn-alert: #b42318;
        --ldn-shadow: 0 18px 44px rgba(23,37,34,.16);
        position: sticky; top: 0; z-index: 110;
        width: 100%; margin: 0; justify-self: stretch; align-self: start; grid-column: 1 / -1;
        background: var(--ldn-bg); color: var(--ldn-ink);
        border-bottom: 1px solid var(--ldn-line);
        backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px);
        font-family: 'Nunito Sans', 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif;
        line-height: 1.3;
    }
    [data-color-mode="dark"] .lumina-dash-nav {
        --ldn-bg: rgba(23,37,34,.92); --ldn-solid: #1d3330; --ldn-ink: #eef6f2; --ldn-muted: #a8c5ba;
        --ldn-line: #34524a; --ldn-soft: #24443b; --ldn-pine: #8fd3bd; --ldn-pine-dark: #b8e8d8; --ldn-alert: #e5534b;
        --ldn-shadow: 0 18px 44px rgba(0,0,0,.45);
    }
    .lumina-dash-nav *, .lumina-dash-nav *::before, .lumina-dash-nav *::after { box-sizing: border-box; }
    .lumina-dash-nav svg { flex-shrink: 0; }
    .lumina-dash-nav .ldn-bar {
        display: flex; align-items: center; gap: .5rem;
        width: min(1160px, calc(100% - 24px)); min-height: 64px; margin: 0 auto;
    }
    .lumina-dash-nav a { color: inherit; text-decoration: none; }
    /* Aísla la barra de los estilos de enlaces de cada layout (auth, cuestionarios). */
    [data-color-mode] .lumina-dash-nav[data-dashboard-nav] :is(a, summary, button) { color: var(--ldn-ink); font-weight: inherit; }
    [data-color-mode] .lumina-dash-nav[data-dashboard-nav] .dash-menu :is(a, button):hover { color: var(--ldn-pine-dark); }
    [data-color-mode] .lumina-dash-nav[data-dashboard-nav] .dash-menu .ldn-logout { color: var(--ldn-alert); }
    .lumina-dash-nav[data-dashboard-nav] .dash-menu { margin: 0; }
    .lumina-dash-nav[data-dashboard-nav] p { margin-top: 0; }
    .lumina-dash-nav details { position: relative; }
    .lumina-dash-nav summary { list-style: none; cursor: pointer; }
    .lumina-dash-nav summary::-webkit-details-marker { display: none; }

    .lumina-dash-nav .ldn-icon-btn {
        position: relative; display: inline-flex; align-items: center; justify-content: center;
        width: 42px; height: 42px; padding: 0; border-radius: 12px;
        border: 1px solid transparent; background: transparent; color: var(--ldn-ink);
        font: inherit; cursor: pointer;
        transition: background .18s ease, border-color .18s ease, transform .18s ease;
    }
    .lumina-dash-nav .ldn-icon-btn:hover,
    .lumina-dash-nav details[open] > .ldn-icon-btn { background: var(--ldn-soft); border-color: var(--ldn-line); }
    .lumina-dash-nav .ldn-icon-btn:active { transform: scale(.94); }
    .lumina-dash-nav :is(a, button, summary):focus-visible { outline: 3px solid var(--ldn-pine); outline-offset: 2px; }

    .lumina-dash-nav .dash-home {
        display: inline-flex; align-items: center; gap: .55rem; min-height: 42px;
        margin-inline-end: auto; padding: .25rem .5rem .25rem .25rem; border-radius: 12px; min-width: 0;
    }
    .lumina-dash-nav .dash-home img { width: 34px; height: 34px; object-fit: contain; transition: transform .25s cubic-bezier(.34,1.56,.64,1); }
    .lumina-dash-nav .dash-home:hover img { transform: rotate(-8deg) scale(1.06); }
    .lumina-dash-nav .ldn-wordmark { display: grid; min-width: 0; }
    .lumina-dash-nav .ldn-wordmark strong { font-size: 1.12rem; font-weight: 850; letter-spacing: -.03em; }
    .lumina-dash-nav .ldn-wordmark small { color: var(--ldn-muted); font-size: .72rem; font-weight: 700; white-space: nowrap; }

    .lumina-dash-nav .ldn-actions { display: flex; align-items: center; gap: .3rem; }
    .lumina-dash-nav .ldn-badge {
        position: absolute; top: 3px; right: 2px; min-width: 18px; height: 18px; padding: 0 5px;
        border-radius: 999px; border: 2px solid var(--ldn-solid);
        background: var(--ldn-alert); color: #fff;
        font-size: .68rem; font-weight: 800; line-height: 14px; text-align: center;
        font-variant-numeric: tabular-nums;
    }
    .lumina-dash-nav .ldn-badge[data-count="0"] { display: none; }
    .lumina-dash-nav .ldn-badge--messages { background: var(--ldn-pine); color: var(--ldn-solid); }
    .lumina-dash-nav [data-ring] svg { animation: ldn-ring .9s ease-in-out 2; transform-origin: 50% 15%; }
    .lumina-dash-nav [data-ring] .ldn-badge { animation: ldn-pop .45s cubic-bezier(.34,1.56,.64,1); }
    @keyframes ldn-ring { 0%,100% { transform: rotate(0); } 20% { transform: rotate(16deg); } 40% { transform: rotate(-13deg); } 60% { transform: rotate(8deg); } 80% { transform: rotate(-4deg); } }
    @keyframes ldn-pop { 0% { transform: scale(.4); } 100% { transform: scale(1); } }

    .lumina-dash-nav .ldn-theme [data-icon] { display: none; }
    .lumina-dash-nav .ldn-theme[data-mode="system"] [data-icon="system"],
    .lumina-dash-nav .ldn-theme[data-mode="day"] [data-icon="day"],
    .lumina-dash-nav .ldn-theme[data-mode="night"] [data-icon="night"] { display: block; }

    .lumina-dash-nav .ldn-profile > summary { width: auto; gap: .2rem; padding: 0 .3rem 0 .2rem; }
    .lumina-dash-nav .dash-avatar {
        display: grid; place-items: center; width: 34px; height: 34px; overflow: hidden;
        border-radius: 50%; background: var(--ldn-soft); box-shadow: 0 0 0 2px var(--ldn-solid), 0 0 0 3px var(--ldn-line);
    }
    .lumina-dash-nav .dash-avatar :is(img, svg) { width: 100%; height: 100%; object-fit: cover; }
    .lumina-dash-nav .ldn-chevron { color: var(--ldn-muted); transition: transform .2s ease; }
    .lumina-dash-nav details[open] .ldn-chevron { transform: rotate(180deg); }

    .lumina-dash-nav .dash-menu {
        position: absolute; top: calc(100% + 8px); inset-inline-end: 0; z-index: 2;
        width: min(17rem, calc(100vw - 24px)); padding: .45rem;
        border: 1px solid var(--ldn-line); border-radius: 16px;
        background: var(--ldn-solid); box-shadow: var(--ldn-shadow);
        transform-origin: top right; animation: ldn-menu .18s ease-out;
    }
    .lumina-dash-nav .dash-sections .dash-menu { inset-inline-start: 0; inset-inline-end: auto; transform-origin: top left; }
    @keyframes ldn-menu { from { opacity: 0; transform: translateY(-6px) scale(.97); } to { opacity: 1; transform: none; } }
    .lumina-dash-nav .dash-menu :is(a, button) {
        display: flex; align-items: center; gap: .65rem; width: 100%; min-height: 42px;
        padding: .5rem .7rem; border: 0; border-radius: 10px; background: transparent; color: var(--ldn-ink);
        font: inherit; font-size: .92rem; font-weight: 650; text-align: start; cursor: pointer; overflow-wrap: anywhere;
    }
    .lumina-dash-nav .dash-menu :is(a, button):hover { background: var(--ldn-soft); color: var(--ldn-pine-dark); }
    .lumina-dash-nav .dash-menu svg { color: var(--ldn-muted); }
    .lumina-dash-nav .dash-menu :is(a, button):hover svg { color: inherit; }
    .lumina-dash-nav .dash-menu hr { margin: .35rem .3rem; border: 0; border-top: 1px solid var(--ldn-line); }
    .lumina-dash-nav .dash-menu form { margin: 0; }
    .lumina-dash-nav .ldn-menu-head { display: flex; align-items: center; gap: .7rem; padding: .55rem .6rem .7rem; }
    .lumina-dash-nav .ldn-menu-head .dash-avatar { width: 44px; height: 44px; }
    .lumina-dash-nav .ldn-menu-head strong { display: block; font-size: .98rem; overflow-wrap: anywhere; }
    .lumina-dash-nav .ldn-menu-head span { color: var(--ldn-muted); font-size: .8rem; font-weight: 650; }
    .lumina-dash-nav .ldn-news:empty { display: none; }
    .lumina-dash-nav .ldn-news {
        width: min(1160px, calc(100% - 24px)); margin: 0 auto .55rem; padding: .45rem .8rem;
        border-radius: 10px; background: var(--ldn-soft); color: var(--ldn-pine-dark);
        font-size: .86rem; font-weight: 700; animation: ldn-menu .25s ease-out;
    }

    @media (max-width: 640px) {
        .lumina-dash-nav .ldn-wordmark small { display: none; }
        .lumina-dash-nav .ldn-actions { gap: .1rem; }
        .lumina-dash-nav .ldn-icon-btn { width: 40px; height: 40px; }
        .lumina-dash-nav .ldn-chevron { display: none; }
        .lumina-dash-nav .ldn-profile > summary { padding: 0; }
    }
    @media (max-width: 400px) {
        .lumina-dash-nav .ldn-bar { gap: .15rem; width: calc(100% - 16px); }
        .lumina-dash-nav .ldn-wordmark { display: none; }
    }
    @media (prefers-reduced-motion: reduce) {
        .lumina-dash-nav *, .lumina-dash-nav *::before, .lumina-dash-nav *::after { animation: none !important; transition: none !important; }
    }
</style>
<header class="lumina-dash-nav" data-dashboard-nav>
    <nav class="ldn-bar" aria-label="Navegación principal">
        <details class="dash-sections">
            <summary class="ldn-icon-btn" aria-label="Menú" title="Menú">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h10" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
            </summary>
            <div class="dash-menu">
                <a href="{{ route($isProfessional ? 'professional.dashboard' : 'dashboard') }}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 11.5 12 5l8 6.5V19a1 1 0 0 1-1 1h-4.5v-5h-5v5H5a1 1 0 0 1-1-1v-7.5Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
                    Mi panel
                </a>
                @if ($isProfessional)
                    <a href="{{ route('professional.questionnaires.index') }}">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="5" y="3.5" width="14" height="17" rx="2.5" stroke="currentColor" stroke-width="1.8"/><path d="M9 9h6M9 13h6M9 17h3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                        Cuestionarios
                    </a>
                    @if (\App\Models\ProfessionalConsent::available())
                        <a href="{{ route('professional.invitations') }}">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M16 19v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 17.5V19" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><circle cx="10" cy="8" r="3.5" stroke="currentColor" stroke-width="1.8"/><path d="M19 8v6M16 11h6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                            Solicitudes
                        </a>
                    @endif
                    @if ($navTemplates)
                        <a href="{{ route('professional.templates.index') }}">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="4" y="4" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.8"/><rect x="13" y="4" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.8"/><rect x="4" y="13" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.8"/><rect x="13" y="13" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.8"/></svg>
                            Plantillas
                        </a>
                    @endif
                @else
                    <a href="{{ route('child-profiles.create') }}">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="8.5" stroke="currentColor" stroke-width="1.8"/><path d="M12 8.5v7M8.5 12h7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                        Nuevo perfil educativo
                    </a>
                @endif
                <a href="{{ route('foxy.show') }}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 18.5V7a2.5 2.5 0 0 1 2.5-2.5h9A2.5 2.5 0 0 1 19 7v6.5a2.5 2.5 0 0 1-2.5 2.5H8.5L5 18.5Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M9.5 9.2a2.5 2.5 0 1 1 3.3 2.4c-.5.2-.8.6-.8 1.1" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                    Ayuda de Foxy
                </a>
                <hr>
                <a href="{{ route('inicio') }}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="8.5" stroke="currentColor" stroke-width="1.8"/><path d="M3.5 12h17M12 3.5c2.3 2.4 3.5 5.2 3.5 8.5s-1.2 6.1-3.5 8.5c-2.3-2.4-3.5-5.2-3.5-8.5S9.7 5.9 12 3.5Z" stroke="currentColor" stroke-width="1.6"/></svg>
                    Inicio público
                </a>
            </div>
        </details>

        <a class="dash-home" href="{{ route($isProfessional ? 'professional.dashboard' : 'dashboard') }}" aria-label="Volver al panel" title="Volver al panel">
            @if ($logo)<img src="{{ asset($logo) }}" alt="" width="34" height="34">@endif
            <span class="ldn-wordmark" aria-hidden="true">
                <strong>Lúmina</strong>
                <small>{{ $isProfessional ? 'Panel profesional' : 'Panel familiar' }}</small>
            </span>
        </a>

        <div class="ldn-actions">
            @if ($hasInbox)
                <a class="ldn-icon-btn" data-nav-bell href="{{ route('notifications.index') }}" aria-label="Notificaciones, {{ $counts['notifications'] }} sin leer" title="Notificaciones">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 16.5V11a6 6 0 1 1 12 0v5.5l1.5 2h-15l1.5-2Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M10 20.5a2.2 2.2 0 0 0 4 0" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    <span class="ldn-badge" aria-hidden="true" data-unread-notifications data-count="{{ $counts['notifications'] }}">{{ $counts['notifications'] }}</span>
                </a>
            @endif
            @if (\App\Services\EducationalMessaging::available())
                <a class="ldn-icon-btn" href="{{ route('educational-messages.index') }}" aria-label="Mensajes, {{ $counts['message_threads'] }} conversaciones sin leer" title="Mensajes">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 6.5A2.5 2.5 0 0 1 6.5 4h11A2.5 2.5 0 0 1 20 6.5v8a2.5 2.5 0 0 1-2.5 2.5H10l-4.5 3.5V17h0A1.5 1.5 0 0 1 4 15.5v-9Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M8.5 9.5h7M8.5 12.5h4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    <span class="ldn-badge ldn-badge--messages" aria-hidden="true" data-unread-message-threads data-count="{{ $counts['message_threads'] }}">{{ $counts['message_threads'] }}</span>
                </a>
            @endif
            <button id="lumina-dash-theme" class="ldn-icon-btn ldn-theme" type="button" data-mode="system" aria-label="Cambiar tema">
                <svg data-icon="system" width="21" height="21" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="8" stroke="currentColor" stroke-width="1.8"/><path d="M12 4a8 8 0 0 1 0 16V4Z" fill="currentColor"/></svg>
                <svg data-icon="day" width="21" height="21" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="4" stroke="currentColor" stroke-width="1.8"/><path d="M12 2.5v2M12 19.5v2M2.5 12h2M19.5 12h2M5.3 5.3l1.4 1.4M17.3 17.3l1.4 1.4M5.3 18.7l1.4-1.4M17.3 6.7l1.4-1.4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                <svg data-icon="night" width="21" height="21" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M19.5 14.5A8 8 0 0 1 9.5 4.5a8 8 0 1 0 10 10Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
            </button>
            <details class="ldn-profile">
                <summary class="ldn-icon-btn" aria-label="Menú de perfil" title="{{ $navName }}">
                    <span class="dash-avatar">
                        @if ($navPhoto)
                            <img src="{{ route('professional.profile.photo.show') }}" alt="">
                        @else
                            <x-student-avatar :type="$menuProfile['avatar'] ?? 'owl'" size="34" />
                        @endif
                    </span>
                    <svg class="ldn-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m6 9 6 6 6-6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </summary>
                <div class="dash-menu">
                    <div class="ldn-menu-head">
                        <span class="dash-avatar" aria-hidden="true">
                            @if ($navPhoto)
                                <img src="{{ route('professional.profile.photo.show') }}" alt="">
                            @else
                                <x-student-avatar :type="$menuProfile['avatar'] ?? 'owl'" size="44" />
                            @endif
                        </span>
                        <span>
                            <strong>{{ $navName }}</strong>
                            <span>{{ $isProfessional ? 'Cuenta profesional' : 'Cuenta de tutor' }}</span>
                        </span>
                    </div>
                    <hr>
                    <a href="{{ route('adult-profile.show') }}">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8.5" r="3.8" stroke="currentColor" stroke-width="1.8"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                        Perfil y configuración
                    </a>
                    @if ($isProfessional)
                        <a href="{{ route('professional.profile.edit') }}">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3.5" y="5" width="17" height="14" rx="2.5" stroke="currentColor" stroke-width="1.8"/><circle cx="9" cy="11" r="2.2" stroke="currentColor" stroke-width="1.6"/><path d="M5.8 16a3.4 3.4 0 0 1 6.4 0M14.5 10h3.5M14.5 13.5h3.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                            Perfil profesional
                        </a>
                    @endif
                    <a href="{{ route('account.security') }}">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3.5 5 6v5.5c0 4.3 3 7.6 7 9 4-1.4 7-4.7 7-9V6l-7-2.5Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="m9 12 2.2 2.2L15.5 10" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        Seguridad
                    </a>
                    <hr>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="ldn-logout" type="submit">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M14 4.5H6.5a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2H14M10 12h10M16.5 8.5 20 12l-3.5 3.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            Cerrar sesión
                        </button>
                    </form>
                </div>
            </details>
        </div>
    </nav>
    <p class="ldn-news" role="status" data-inbox-news></p>
</header>
<script>
(() => {
    const nav = document.querySelector('[data-dashboard-nav]');
    const theme = document.getElementById('lumina-dash-theme');
    const modes = ['system', 'day', 'night'];
    const labels = { system: 'automático', day: 'claro', night: 'oscuro' };
    const showTheme = () => {
        const mode = luminaTheme.current();
        const next = modes[(modes.indexOf(mode) + 1) % modes.length];
        theme.dataset.mode = mode;
        theme.setAttribute('aria-label', 'Tema ' + labels[mode] + '. Cambiar a tema ' + labels[next]);
        theme.title = 'Tema ' + labels[mode];
    };
    theme.addEventListener('click', () => luminaTheme.set(modes[(modes.indexOf(luminaTheme.current()) + 1) % modes.length]));
    document.addEventListener('lumina:color-mode', showTheme);
    showTheme();

    nav.addEventListener('toggle', event => {
        if (event.target.open) for (const other of nav.querySelectorAll('details[open]')) if (other !== event.target) other.open = false;
    }, true);
    nav.addEventListener('keydown', event => {
        if (event.key !== 'Escape') return;
        const menu = event.target.closest('details[open]');
        if (menu) { menu.open = false; menu.querySelector('summary').focus(); }
    });
    document.addEventListener('click', event => {
        if (!nav.contains(event.target)) for (const open of nav.querySelectorAll('details[open]')) open.open = false;
    });

    const cursor = {{ (int) $counts['cursor'] }};
    if (!cursor) return;
    try {
        const key = 'lumina.inbox.' + {{ (int) $account->id }};
        if (cursor <= Number(sessionStorage.getItem(key))) return;
        sessionStorage.setItem(key, cursor);
        const notice = nav.querySelector('[data-inbox-news]');
        const bell = nav.querySelector('[data-nav-bell]');
        notice.textContent = 'Tienes notificaciones nuevas.';
        if (bell) {
            bell.dataset.ring = '';
            setTimeout(() => delete bell.dataset.ring, 2000);
        }
        setTimeout(() => { notice.textContent = ''; }, 4500);
    } catch {}
})();
</script>
