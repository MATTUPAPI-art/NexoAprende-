@extends('auth.layout')

@section('title', 'Modo supervisado')

@section('content')
    <main class="security-layout">
        <header>
            <span class="brand">Lúmina</span>
            <h1>Modo supervisado</h1>
            @if ($profile)
                <p>Actividades de {{ $profile->name }}.</p>
            @else
                <p>El perfil seleccionado ya no está disponible.</p>
            @endif
        </header>
        <div class="security-grid">
            @if ($profile)
                <section class="card">
                    <h2>Actividades y tareas</h2>
                    <ul>
                        <li><a href="{{ route('child-profiles.activities.attention', $profile) }}">Atención</a></li>
                        <li><a href="{{ route('child-profiles.activities.memory', $profile) }}">Memoria</a></li>
                        <li><a href="{{ route('child-profiles.activities.reading', $profile) }}">Lectura</a></li>
                        @if ($activitiesAvailable)
                            <li><a href="{{ route('activity-assignments.index', $profile) }}">Actividades asignadas</a></li>
                        @endif
                        @if ($questionnairesAvailable)
                            <li><a href="{{ route('assigned-questionnaires.index', $profile) }}">Cuestionarios asignados</a></li>
                        @endif
                    </ul>
                </section>
            @endif
            <section class="card">
                <h2>Volver al panel familiar</h2>
                <p>Esta acción requiere la contraseña del tutor.</p>
                <form method="POST" action="{{ route('student.leave') }}">
                    @csrf
                    <div class="field">
                        <label for="tutor-password">Contraseña del tutor</label>
                        <input id="tutor-password" name="password" type="password" autocomplete="current-password" required
                               @error('password') aria-invalid="true" aria-describedby="leave-error" @enderror>
                        @error('password') <p class="field-error" id="leave-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="button-secondary">Volver al panel familiar</button>
                </form>
            </section>
        </div>
    </main>
@endsection
