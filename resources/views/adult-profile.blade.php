@extends('auth.layout')

@section('title', 'Perfil y configuración')

@section('content')
<style>
    body.lumina-auth { display: block; padding: 0; }
    .adult-profile {
        --ap-ink: #25342f; --ap-muted: #53635b; --ap-line: #d7ded4; --ap-surface: #fff; --ap-surface-2: #fafaf7; --ap-pine: #176b5b; --ap-soft: #e6f4ef;
        width: min(46rem, calc(100% - 2rem)); margin: 1.75rem auto 4rem; color: var(--ap-ink);
        font-family: 'Nunito Sans', 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif;
    }
    [data-color-mode="dark"] .adult-profile { --ap-ink: #eef6f2; --ap-muted: #a8c5ba; --ap-line: #34524a; --ap-surface: #1d3330; --ap-surface-2: #172522; --ap-pine: #8fd3bd; --ap-soft: #1f4339; }
    .adult-profile .ap-head { display: flex; align-items: center; gap: 1rem; margin-bottom: 1.25rem; }
    .adult-profile .ap-head-avatar { display: grid; place-items: center; width: 64px; height: 64px; overflow: hidden; border-radius: 50%; background: var(--ap-surface); box-shadow: 0 0 0 3px var(--ap-pine); flex-shrink: 0; }
    .adult-profile .ap-head-avatar :is(img, svg) { width: 100%; height: 100%; object-fit: cover; }
    .adult-profile h1 { margin: 0 0 .2rem; font-size: clamp(1.6rem, 4vw, 2.1rem); }
    .adult-profile .ap-sub { margin: 0; color: var(--ap-muted); }
    .adult-profile .ap-alert { margin: 0 0 1rem; padding: .8rem 1rem; border-radius: 12px; font-weight: 700; }
    .adult-profile .ap-alert--ok { border: 1px solid #9ed8b8; background: #e9f8f0; color: #146c43; }
    .adult-profile .ap-alert--error { border: 1px solid #efc5bd; background: #fff4ef; color: #972b22; }
    .adult-profile .ap-alert--error ul { margin: 0; padding-inline-start: 1.2rem; }
    [data-color-mode="dark"] .adult-profile .ap-alert--ok { background: #1a3028; border-color: #2e5c48; color: #7ecbab; }
    [data-color-mode="dark"] .adult-profile .ap-alert--error { background: #3a1d1a; border-color: #6e2f29; color: #ffb7ae; }
    .adult-profile form { display: grid; gap: 1rem; }
    .adult-profile .ap-section {
        display: grid; gap: .9rem; min-width: 0; margin: 0; padding: 1.2rem 1.25rem 1.3rem;
        border: 1px solid var(--ap-line); border-radius: 18px; background: var(--ap-surface);
        box-shadow: 0 2px 8px rgba(23,37,34,.05);
    }
    .adult-profile .ap-section > legend, .adult-profile .ap-section > h2 { padding: 0 .35rem; margin: 0; font-size: 1.05rem; font-weight: 850; letter-spacing: -.01em; }
    .adult-profile .ap-section > h2 { padding: 0; }
    .adult-profile .ap-field { display: grid; gap: .35rem; font-weight: 750; font-size: .92rem; color: var(--ap-ink); }
    .adult-profile .ap-hint { color: var(--ap-muted); font-size: .8rem; font-weight: 600; }
    .adult-profile .ap-field :is(input, textarea) {
        width: 100%; min-height: 44px; padding: .6rem .8rem; border: 1px solid var(--ap-line); border-radius: 12px;
        background: var(--ap-surface-2); color: var(--ap-ink); font: inherit; font-weight: 600;
    }
    .adult-profile .ap-field textarea { min-height: 6.5rem; resize: vertical; }
    .adult-profile .ap-field :is(input, textarea):focus { outline: none; border-color: var(--ap-pine); box-shadow: 0 0 0 4px color-mix(in srgb, var(--ap-pine) 22%, transparent); }
    .adult-profile .ap-avatars { display: flex; flex-wrap: wrap; gap: .7rem; margin: 0; padding: 0; border: 0; }
    .adult-profile .ap-avatars legend { margin-bottom: .45rem; font-weight: 750; font-size: .92rem; }
    .adult-profile .ap-avatar { position: relative; display: grid; justify-items: center; gap: .35rem; padding: .6rem .8rem; border: 2px solid var(--ap-line); border-radius: 16px; background: var(--ap-surface-2); cursor: pointer; font-size: .84rem; font-weight: 800; transition: border-color .18s ease, transform .2s cubic-bezier(.34,1.56,.64,1); }
    .adult-profile .ap-avatar input { position: absolute; inset: 0; width: 100%; height: 100%; margin: 0; opacity: 0; cursor: pointer; }
    .adult-profile .ap-avatar:hover { transform: translateY(-2px); }
    .adult-profile .ap-avatar:has(input:checked) { border-color: var(--ap-pine); background: var(--ap-soft); }
    .adult-profile .ap-avatar:has(input:focus-visible) { outline: 3px solid var(--ap-pine); outline-offset: 3px; }
    .adult-profile .ap-check { display: flex; align-items: flex-start; gap: .6rem; padding: .75rem .85rem; border: 1px solid var(--ap-line); border-radius: 12px; background: var(--ap-surface-2); font-weight: 650; font-size: .9rem; color: var(--ap-ink); }
    .adult-profile .ap-check input { width: 18px; height: 18px; margin-top: 2px; accent-color: #176b5b; flex-shrink: 0; }
    .adult-profile .ap-save { display: flex; justify-content: flex-end; }
    .adult-profile .ap-save button {
        min-height: 48px; padding: .7rem 1.5rem; border: 0; border-radius: 13px; background: #105446; color: #fff;
        font: inherit; font-weight: 900; cursor: pointer; transition: background .18s ease, transform .18s ease;
    }
    .adult-profile .ap-save button:hover { background: #0c4337; transform: translateY(-1px); }
    .adult-profile .ap-links { display: grid; gap: .5rem; }
    .adult-profile .ap-link {
        display: flex; align-items: center; gap: .75rem; min-height: 52px; padding: .7rem .9rem; border: 1px solid var(--ap-line); border-radius: 14px;
        background: var(--ap-surface-2); color: var(--ap-ink); font-weight: 800; text-decoration: none; transition: border-color .18s ease, background .18s ease;
    }
    [data-color-mode] .adult-profile .ap-link { color: var(--ap-ink); }
    .adult-profile .ap-link:hover { border-color: var(--ap-pine); background: var(--ap-soft); }
    .adult-profile .ap-link svg { color: var(--ap-pine); flex-shrink: 0; }
    .adult-profile .ap-link small { display: block; color: var(--ap-muted); font-weight: 600; }
    .adult-profile .ap-link .ap-arrow { margin-inline-start: auto; color: var(--ap-muted); }
    @media (max-width: 520px) { .adult-profile { width: calc(100% - 1.5rem); } .adult-profile .ap-save button { width: 100%; } }
    @media (prefers-reduced-motion: reduce) { .adult-profile * { transition: none !important; } }
</style>
@php
    $apIsProfessional = $person->isProfessional();
    $apPhoto = $apIsProfessional && $person->professionalProfile
        && \App\Http\Controllers\ProfessionalPhotoController::hasPhoto($person->professionalProfile);
    $apAvatar = old('avatar', $preferences['avatar'] ?? 'owl');
@endphp
@include('partials.dashboard-nav', ['hasPhoto' => $apPhoto])
<main class="adult-profile">
    <header class="ap-head">
        <span class="ap-head-avatar" aria-hidden="true">
            @if ($apPhoto)
                <img src="{{ route('professional.profile.photo.show') }}" alt="">
            @else
                <x-student-avatar :type="$preferences['avatar'] ?? 'owl'" size="64" />
            @endif
        </span>
        <div>
            <h1>Perfil y configuración</h1>
            <p class="ap-sub">{{ $preferences['nickname'] ?? $person->name }} · {{ $apIsProfessional ? 'Cuenta profesional' : 'Cuenta de tutor' }}</p>
        </div>
    </header>

    @if (session('success'))<p class="ap-alert ap-alert--ok" role="status">{{ session('success') }}</p>@endif
    @if ($errors->any())
        <div class="ap-alert ap-alert--error" role="alert"><ul>@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>
    @endif

    @if (\App\Services\DashboardPreferences::available($person))
        <form method="POST" action="{{ route('adult-profile.update') }}">
            @csrf @method('PUT')
            <fieldset class="ap-section">
                <legend>Cómo te ven en Lúmina</legend>
                <label class="ap-field">Apodo
                    <input name="nickname" maxlength="32" value="{{ old('nickname', $preferences['nickname'] ?? '') }}" autocomplete="nickname">
                    <span class="ap-hint">Se muestra en tu panel. Tu nombre registrado no cambia.</span>
                </label>
                <fieldset class="ap-avatars">
                    <legend>Avatar{{ $apPhoto ? ' (se usa si retiras tu fotografía)' : '' }}</legend>
                    @foreach (\App\Services\DashboardPreferences::AVATARS as $avatar)
                        <label class="ap-avatar">
                            <input type="radio" name="avatar" value="{{ $avatar }}" @checked($apAvatar === $avatar)>
                            <x-student-avatar :type="$avatar" size="56" />
                            {{ \App\Services\StudentExperience::AVATARS[$avatar] }}
                        </label>
                    @endforeach
                </fieldset>
            </fieldset>

            <fieldset class="ap-section">
                <legend>Presentación</legend>
                <label class="ap-field">Descripción
                    <textarea name="description" maxlength="500">{{ old('description', $preferences['description'] ?? '') }}</textarea>
                    <span class="ap-hint">Opcional. Máximo 500 caracteres.</span>
                </label>
                <label class="ap-field">Enlace opcional
                    <input type="url" name="link" maxlength="255" value="{{ old('link', $preferences['link'] ?? '') }}" placeholder="https://">
                </label>
                @if ($apIsProfessional)
                    <input type="hidden" name="share_presentation" value="0">
                    <label class="ap-check">
                        <input type="checkbox" name="share_presentation" value="1" @checked(old('share_presentation', $preferences['share_presentation'] ?? false))>
                        <span>Mostrar descripción y enlace a tutores con un vínculo autorizado</span>
                    </label>
                @endif
            </fieldset>

            @include('partials.background-fields')

            <div class="ap-save"><button type="submit">Guardar cambios</button></div>
        </form>
    @else
        <p class="ap-alert ap-alert--error">Las preferencias de perfil estarán disponibles al activar la actualización de la base de datos.</p>
    @endif

    <section class="ap-section" style="margin-top:1rem" aria-labelledby="ap-account">
        <h2 id="ap-account">Cuenta y seguridad</h2>
        <div class="ap-links">
            @if ($apIsProfessional)
                <a class="ap-link" href="{{ route('professional.profile.edit') }}">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3.5" y="5" width="17" height="14" rx="2.5" stroke="currentColor" stroke-width="1.8"/><circle cx="9" cy="11" r="2.2" stroke="currentColor" stroke-width="1.6"/><path d="M5.8 16a3.4 3.4 0 0 1 6.4 0M14.5 10h3.5M14.5 13.5h3.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                    <span>Fotografía, credenciales y verificación<small>La fotografía es necesaria para aparecer en la búsqueda.</small></span>
                    <span class="ap-arrow" aria-hidden="true">›</span>
                </a>
            @endif
            <a class="ap-link" href="{{ route('account.security') }}">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3.5 5 6v5.5c0 4.3 3 7.6 7 9 4-1.4 7-4.7 7-9V6l-7-2.5Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="m9 12 2.2 2.2L15.5 10" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <span>Seguridad de la cuenta<small>Contraseña, verificación en dos pasos y sesiones.</small></span>
                <span class="ap-arrow" aria-hidden="true">›</span>
            </a>
        </div>
    </section>
</main>
@endsection
