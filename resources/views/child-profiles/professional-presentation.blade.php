@extends('auth.layout')
@section('title', 'Presentación profesional')
@section('content')
<main class="security-layout">
    <p><a href="{{ $supervised ? route('student.supervised') : route('child-profiles.professionals', $childProfile) }}">Volver</a></p>
    @if (session('success'))<p role="status">{{ session('success') }}</p>@endif
    <section class="card">
        <h1>{{ $professional->user->name }}</h1>
        @if ($shared)
            <img src="{{ route('child-profiles.professionals.photo', [$childProfile, $professional]) }}" width="112" height="112" alt="Fotografía profesional">
        @endif
        <p>{{ $professional->specialty }}</p>
        <p>{{ (int) $professional->years_experience }} años de experiencia</p>
        <p>{{ $professional->verificationLabel() }}</p>
        @if ($presentation['share_presentation'] ?? false)
            @if (!empty($presentation['description']))<p>{{ $presentation['description'] }}</p>@endif
            @if (!empty($presentation['link']))<p><a href="{{ $presentation['link'] }}" rel="nofollow noreferrer">Enlace profesional</a></p>@endif
        @endif
    </section>
    @unless ($supervised)
        <section class="card">
            <h2>Permisos y comunicación</h2>
            @if ($thread)
                <p><a href="{{ route('educational-messages.show', $thread) }}">Abrir conversación</a></p>
            @elseif ($professional->verified && $professional->pivot->allow_progress && \App\Http\Controllers\EducationalMessagingController::available())
                <form method="POST" action="{{ route('educational-messages.enable', [$childProfile, $professional]) }}">
                    @csrf
                    <label><input name="permission" type="checkbox" value="1" required> Autorizo mensajes educativos privados con este profesional para este perfil.</label>
                    <button type="submit">Habilitar conversación</button>
                </form>
            @endif
            <p><a href="{{ route('child-profiles.professionals', $childProfile) }}">Gestionar permisos y mensajería</a></p>
            @error('remove')<p role="alert">{{ $message }}</p>@enderror
            <form method="POST" action="{{ route('child-profiles.professionals.restrict', [$childProfile, $professional]) }}">
                @csrf
                @method('PATCH')
                @foreach (\App\Models\ProfessionalConsent::SCOPES as $scope => $description)
                    @if ($professional->pivot->$scope)
                        <label><input type="checkbox" name="remove[]" value="{{ $scope }}"> Retirar permiso de {{ lcfirst($description) }}</label>
                    @endif
                @endforeach
                <button type="submit">Restringir permisos</button>
            </form>
            <form method="POST" action="{{ route('child-profiles.professionals.destroy', [$childProfile, $professional]) }}">
                @csrf
                @method('DELETE')
                <button type="submit">Desvincular</button>
            </form>
        </section>
    @endunless
</main>
@endsection
