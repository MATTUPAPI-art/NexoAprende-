@extends('auth.layout')

@section('title', 'Salir del modo supervisado')

@section('content')
<main class="security-layout">
    <h1>Salir del modo supervisado</h1>
    <p>Introduce la contraseña del tutor para volver al panel familiar.</p>
    <form method="POST" action="{{ route('student.leave') }}">
        @csrf
        <label for="tutor-password">Contraseña del tutor</label>
        <input id="tutor-password" name="password" type="password" autocomplete="current-password" required
            @error('password') aria-invalid="true" aria-describedby="leave-error" @enderror>
        @error('password') <p id="leave-error" role="alert">{{ $message }}</p> @enderror
        <button type="submit">Volver al panel familiar</button>
    </form>
    <p><a href="{{ route('student.supervised') }}">Volver al perfil</a></p>
</main>
@endsection
