@extends('errors.layout')
@section('title', 'Sin acceso')
@section('body')
<p class="err-code" aria-hidden="true">403</p>
<h1 class="err-title">Acceso no permitido</h1>
<p class="err-desc">
    No tienes permiso para ver esta página. Si crees que es un error,
    cierra sesión y vuelve a ingresar.
</p>
<div class="err-actions">
    @auth
        <a class="err-btn err-btn--primary" href="{{ route('dashboard') }}">Ir al panel</a>
        <form method="POST" action="{{ route('logout') }}" style="display:contents">
            @csrf
            <button class="err-btn err-btn--outline" type="submit">Cerrar sesión</button>
        </form>
    @else
        <a class="err-btn err-btn--primary" href="{{ route('login') }}">Iniciar sesión</a>
        <a class="err-btn err-btn--outline" href="{{ route('inicio') }}">Ir al inicio</a>
    @endauth
</div>
@endsection
