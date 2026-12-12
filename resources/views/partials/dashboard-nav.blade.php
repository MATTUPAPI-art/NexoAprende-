@php
    $account = auth()->user();
    $isProfessional = $account->isProfessional();
    $menuProfile = \App\Services\DashboardPreferences::read($account);
    $logo = \App\Services\LuminaAssets::path('lumina-logo', 'full');
    $hasInbox = \App\Services\EducationalInbox::available();
    $counts = $hasInbox ? app(\App\Services\EducationalInbox::class)->unreadCounts($account)
        : ['notifications' => 0, 'message_threads' => 0, 'cursor' => 0];
@endphp
<style>
    .lumina-dash-nav { position:sticky; top:0; z-index:110; background:#fffdf7; color:#25342f; border-bottom:1px solid #c8dbd4; }
    .lumina-dash-nav nav { display:flex; align-items:center; gap:.55rem; max-width:1200px; margin:auto; padding:.5rem .75rem; }
    .lumina-dash-nav a { color:inherit; text-decoration:none; }
    .lumina-dash-nav a:hover { text-decoration:underline; }
    .lumina-dash-nav summary { display:flex; align-items:center; gap:.25rem; list-style:none; cursor:pointer; }
    .lumina-dash-nav summary::-webkit-details-marker { display:none; }
    .lumina-dash-nav details { position:relative; }
    .lumina-dash-nav .dash-menu { position:absolute; inset-inline-end:0; min-width:11rem; padding:.5rem; border:1px solid #8ea79e; border-radius:.75rem; background:inherit; }
    .lumina-dash-nav .dash-sections .dash-menu { inset-inline-start:0; inset-inline-end:auto; }
    .lumina-dash-nav :is(details,.dash-menu) { background:#fffdf7; }
    .lumina-dash-nav .dash-menu :is(a,button,strong) { display:block; width:100%; padding:.35rem; text-align:start; overflow-wrap:anywhere; }
    .lumina-dash-nav .dash-home { display:flex; align-items:center; gap:.25rem; margin-inline-end:auto; font-weight:800; }
    .lumina-dash-nav .dash-avatar { display:block; width:32px; height:32px; border-radius:50%; object-fit:cover; }
    .lumina-dash-nav .dash-count { font-variant-numeric:tabular-nums; font-size:.8rem; }
    .lumina-dash-nav [data-inbox-news]:not(:empty) { margin:0; padding:.3rem .75rem; font-size:.85rem; }
    [data-color-mode="dark"] .lumina-dash-nav, [data-color-mode="dark"] .lumina-dash-nav :is(details,.dash-menu) { background:#172522; color:#eef6f2; }
</style>
<header class="lumina-dash-nav" data-dashboard-nav>
    <nav aria-label="Navegación principal">
        <details class="dash-sections">
            <summary aria-label="Menú">☰</summary>
            <div class="dash-menu">
                <a href="{{ route('inicio') }}">Inicio público</a>
                @if ($isProfessional)
                    <a href="{{ route('professional.questionnaires.index') }}">Cuestionarios</a>
                    @if (\App\Models\ProfessionalConsent::available())
                        <a href="{{ route('professional.invitations') }}">Solicitudes</a>
                    @endif
                @else
                    <a href="{{ route('child-profiles.create') }}">Nuevo perfil educativo</a>
                @endif
                <a href="{{ route('foxy.show') }}">Ayuda de Foxy</a>
            </div>
        </details>
        <a class="dash-home" href="{{ route($isProfessional ? 'professional.dashboard' : 'dashboard') }}" aria-label="Volver al panel">
            @if ($logo)<img src="{{ asset($logo) }}" alt="" width="24" height="24">@endif Lúmina
        </a>
        @if ($hasInbox)
            <a href="{{ route('notifications.index') }}" aria-label="Notificaciones, {{ $counts['notifications'] }} sin leer" title="Notificaciones">
                <span aria-hidden="true">🔔 <span class="dash-count" data-unread-notifications>{{ $counts['notifications'] }}</span></span>
            </a>
        @endif
        @if (\App\Services\EducationalMessaging::available())
            <a href="{{ route('educational-messages.index') }}" aria-label="Mensajes, {{ $counts['message_threads'] }} hilos sin leer" title="Mensajes">
                <span aria-hidden="true">✉ <span class="dash-count" data-unread-message-threads>{{ $counts['message_threads'] }}</span></span>
            </a>
        @endif
        <button id="lumina-dash-theme" type="button" aria-label="Cambiar tema">◑</button>
        <details>
            <summary aria-label="Menú de perfil">
                @if ($isProfessional && ($hasPhoto ?? false))
                    <img class="dash-avatar" src="{{ route('professional.profile.photo.show') }}" alt="">
                @else
                    <x-student-avatar :type="$menuProfile['avatar'] ?? 'owl'" size="32" class="dash-avatar" />
                @endif
            </summary>
            <div class="dash-menu">
                <strong>{{ $menuProfile['nickname'] ?? $account->name }}</strong>
                <a href="{{ route('adult-profile.show') }}">Perfil y configuración</a>
                @if ($isProfessional)<a href="{{ route('professional.profile.edit') }}">Perfil profesional</a>@endif
                <a href="{{ route('account.security') }}">Seguridad</a>
                <form method="POST" action="{{ route('logout') }}">@csrf <button type="submit">Cerrar sesión</button></form>
            </div>
        </details>
    </nav>
    <p role="status" data-inbox-news></p>
</header>
<script>
(() => {
    luminaTheme.bindToggle('lumina-dash-theme');
    const nav = document.querySelector('[data-dashboard-nav]');
    nav.addEventListener('toggle', event => {
        if (event.target.open) for (const other of nav.querySelectorAll('details[open]')) if (other !== event.target) other.open = false;
    }, true);
    nav.addEventListener('keydown', event => {
        if (event.key !== 'Escape') return;
        const menu = event.target.closest('details[open]');
        if (menu) { menu.open = false; menu.querySelector('summary').focus(); }
    });
    const cursor = {{ $counts['cursor'] }};
    if (!cursor) return;
    try {
        const key = 'lumina.inbox.' + {{ (int) $account->id }};
        if (cursor <= Number(sessionStorage.getItem(key))) return;
        sessionStorage.setItem(key, cursor);
        const notice = nav.querySelector('[data-inbox-news]');
        notice.textContent = 'Tienes notificaciones nuevas.';
        setTimeout(() => { notice.textContent = ''; }, 4500);
    } catch {}
})();
</script>
