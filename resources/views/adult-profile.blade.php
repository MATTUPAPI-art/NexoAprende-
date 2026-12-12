@extends('auth.layout')

@section('title', 'Perfil y configuración')

@section('content')
<style>
    body.lumina-auth { display:block; padding:0; }
    .adult-profile { width:min(38rem, calc(100% - 2rem)); margin:1.5rem auto; }
    .adult-profile :is(form,fieldset,label) { display:grid; gap:.55rem; min-width:0; }
    .adult-profile input:not([type=checkbox]), .adult-profile textarea, .adult-profile select { width:100%; }
    .adult-profile fieldset { border:1px solid currentColor; border-radius:.6rem; padding:.75rem; }
</style>
@include('partials.dashboard-nav', ['hasPhoto' => $person->isProfessional() && $person->professionalProfile
    && \App\Http\Controllers\ProfessionalPhotoController::hasPhoto($person->professionalProfile)])
<main class="adult-profile card">
    <h1>Perfil y configuración</h1>
    @if (session('success'))<p role="status">{{ session('success') }}</p>@endif
    @if ($errors->any())
        <ul role="alert">@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
    @endif
    @if ($person->isProfessional())
        <p><a href="{{ route('professional.profile.edit') }}">Fotografía, credenciales y verificación</a></p>
    @endif
    @if (\App\Services\DashboardPreferences::available($person))
        <form method="POST" action="{{ route('adult-profile.update') }}">
            @csrf @method('PUT')
            <label>Apodo <input name="nickname" maxlength="32" value="{{ old('nickname', $preferences['nickname'] ?? '') }}"></label>
            <label>Avatar
                <select name="avatar">
                    @foreach (\App\Services\DashboardPreferences::AVATARS as $avatar)
                        <option value="{{ $avatar }}" @selected(old('avatar', $preferences['avatar'] ?? 'owl') === $avatar)>{{ \App\Services\StudentExperience::AVATARS[$avatar] }}</option>
                    @endforeach
                </select>
            </label>
            <label>Descripción <textarea name="description" maxlength="500">{{ old('description', $preferences['description'] ?? '') }}</textarea></label>
            <label>Enlace opcional <input type="url" name="link" maxlength="255" value="{{ old('link', $preferences['link'] ?? '') }}"></label>
            @if ($person->isProfessional())
                <input type="hidden" name="share_presentation" value="0">
                <label><span><input type="checkbox" name="share_presentation" value="1" @checked(old('share_presentation', $preferences['share_presentation'] ?? false))> Mostrar descripción y enlace a tutores con un vínculo autorizado</span></label>
            @endif
            @include('partials.background-fields')
            <button type="submit">Guardar cambios</button>
        </form>
    @else
        <p>Las preferencias de perfil estarán disponibles al activar la actualización de la base de datos.</p>
    @endif
</main>
@endsection
