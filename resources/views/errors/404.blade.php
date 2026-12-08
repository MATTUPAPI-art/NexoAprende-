@extends('errors.layout')
@section('title', 'Página no encontrada')
@section('body')
<p class="err-code" aria-hidden="true">404</p>
<h1 class="err-title">Esta página no existe</h1>
<p class="err-desc">
    La dirección que buscas no existe o fue movida.
    Comprueba la URL o regresa al panel principal.
</p>
<div class="err-actions">
    @auth
        <a class="err-btn err-btn--primary" href="{{ route('dashboard') }}">Ir al panel</a>
    @else
        <a class="err-btn err-btn--primary" href="{{ route('inicio') }}">Ir al inicio</a>
        <a class="err-btn err-btn--outline" href="{{ route('login') }}">Iniciar sesión</a>
    @endauth
</div>
@endsection
