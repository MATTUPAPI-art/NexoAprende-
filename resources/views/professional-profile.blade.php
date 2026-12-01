@extends('questionnaires.layout')

@section('title', 'Perfil profesional')

@section('content')
<div class="professional-profile">
    <a class="button button-secondary" href="{{ route('professional.dashboard') }}">Panel profesional</a>
    <h1>Perfil profesional</h1>
    <section class="card">
        <h2>Identificador y verificación</h2>
        <p>Comparte este identificador con el tutor para que pueda encontrar tu perfil y decidir si concede acceso.</p>
        @include('partials.public-id')
        <p class="profile-verification" data-verified="{{ $professional->verified ? 'true' : 'false' }}">{{ $professional->verificationLabel() }}</p>
        @if (!$professional->verified && !$professional->verification_requested_at)
            <form method="POST" action="{{ route('professional.profile.verification') }}">
                @csrf
                <button type="submit" class="button button-secondary">Solicitar verificación</button>
            </form>
        @endif
    </section>
    <form method="POST" action="{{ route('professional.profile.update') }}" class="card">
        @csrf
        @method('PUT')
        <h2>Información profesional</h2>
        <p>Si cambias la especialidad o la matrícula, volverás a solicitar su verificación.</p>
        <div class="profile-fields">
        @foreach (['specialty' => 'Especialidad', 'license_number' => 'Matrícula', 'years_experience' => 'Años de experiencia', 'biography' => 'Presentación'] as $key => $label)
            <div class="field">
                <label for="{{ $key }}">{{ $label }}</label>
                @if ($key === 'biography')
                    <textarea id="{{ $key }}" name="{{ $key }}" maxlength="1000"
                        @if ($errors->has($key)) aria-invalid="true" aria-describedby="{{ $key }}-error" @endif>{{ old($key, $professional->{$key}) }}</textarea>
                @else
                    <input id="{{ $key }}" name="{{ $key }}" type="{{ $key === 'years_experience' ? 'number' : 'text' }}"
                        @if ($key === 'years_experience') min="0" max="60" @else maxlength="{{ $key === 'specialty' ? 100 : 80 }}" @endif
                        value="{{ old($key, $professional->{$key}) }}" required
                        @if ($errors->has($key)) aria-invalid="true" aria-describedby="{{ $key }}-error" @endif>
                @endif
                @error($key)<p role="alert" id="{{ $key }}-error">{{ $message }}</p>@enderror
            </div>
        @endforeach
        </div>
        <div class="profile-actions"><button type="submit" class="button button-primary">Guardar cambios</button></div>
    </form>
</div>
@endsection
