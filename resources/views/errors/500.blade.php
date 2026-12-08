@extends('errors.layout')
@section('title', 'Error del servidor')
@section('body')
<p class="err-code" aria-hidden="true">500</p>
<h1 class="err-title">Algo salió mal</h1>
<p class="err-desc">
    Ocurrió un error interno. El equipo ya fue notificado.
    Intenta recargar la página o regresa en unos minutos.
</p>
<div class="err-actions">
    <a class="err-btn err-btn--primary" href="{{ url()->previous('javascript:history.back()') }}" onclick="if(document.referrer){}else{history.back();return false}">Volver atrás</a>
    <a class="err-btn err-btn--outline" href="{{ route('inicio') }}">Ir al inicio</a>
</div>
@endsection
