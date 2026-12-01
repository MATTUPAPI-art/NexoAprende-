@extends('questionnaires.layout')

@section('title', 'Perfil profesional')

@section('content')
    <h1>Perfil profesional</h1>
    <section class="card">
        <h2>Identificador y verificación</h2>
        <p>Comparte este identificador con el tutor para que pueda encontrar tu perfil y decidir si concede acceso.</p>
        <code style="overflow-wrap: anywhere">{{ $professional->public_id }}</code>
        <p role="status">{{ $professional->verificationLabel() }}</p>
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
        @foreach (['specialty' => 'Especialidad', 'license_number' => 'Matrícula', 'years_experience' => 'Años de experiencia', 'biography' => 'Presentación'] as $key => $label)
            <div class="field">
                <label for="{{ $key }}">{{ $label }}</label>
                @if ($key === 'biography')
                    <textarea id="{{ $key }}" name="{{ $key }}" maxlength="1000">{{ old($key, $professional->{$key}) }}</textarea>
                @else
                    <input id="{{ $key }}" name="{{ $key }}" type="{{ $key === 'years_experience' ? 'number' : 'text' }}"
                        @if ($key === 'years_experience') min="0" max="60" @else maxlength="{{ $key === 'specialty' ? 100 : 80 }}" @endif
                        value="{{ old($key, $professional->{$key}) }}" required>
                @endif
                @error($key)<p role="alert">{{ $message }}</p>@enderror
            </div>
        @endforeach
        <button type="submit" class="button button-primary">Guardar cambios</button>
    </form>
@endsection
