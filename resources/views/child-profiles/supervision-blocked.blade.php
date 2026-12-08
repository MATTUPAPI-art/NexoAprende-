@extends('auth.layout')

@section('title', 'Modo supervisado')

@section('content')
<main class="security-layout">
    <h1>Modo supervisado</h1>
    <p>{{ $message }}</p>
    @if ($canExit)
        <p><a href="{{ route('student.supervised') }}">Volver al perfil</a></p>
        <p><a href="{{ route('student.exit') }}">Salir del modo supervisado con contraseña</a></p>
    @else
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit">Cerrar sesión</button>
        </form>
    @endif
</main>
@endsection
