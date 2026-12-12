@extends('questionnaires.layout')

@section('navigation')
    @include('partials.dashboard-nav')
@endsection
@section('title', 'Compartir una plantilla')
@section('content')
    <h1>Revisar {{ $content['title'] }}</h1>
    @include('templates.content')
    <form class="card" method="POST" action="{{ route('professional.templates.publish', $draft) }}">
        @csrf
        <input type="hidden" name="revision" value="{{ $revision }}">
        <p>Comparte solo material educativo general que tengas derecho a distribuir. Revisa también los textos y todas las imágenes en el editor.</p>
        <p><label><input type="checkbox" name="confirmed" value="1" required> Autorizo compartir esta plantilla con profesionales verificados. Confirmo que no contiene datos identificativos, expedientes, respuestas ni resultados de estudiantes.</label></p>
        <p><label><input type="checkbox" name="images" value="1"> Autorizo expresamente compartir todos los adjuntos revisados. Confirmo que son material educativo sin datos personales y que tengo derecho a compartirlos.</label></p>
        @foreach ($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
        <button class="button button-primary">Publicar plantilla</button>
    </form>
    <a href="{{ route('professional.questionnaires.builder', $draft) }}">Revisar borrador y adjuntos en el editor</a>
@endsection
