@extends('questionnaires.layout')

@section('navigation')
    @include('partials.dashboard-nav')
@endsection
@section('title', $record->title)
@section('content')
    <h1>{{ $record->title }}</h1>
    @include('templates.content')
    <form method="POST" action="{{ route('professional.templates.copy', $record) }}">@csrf
        <button class="button button-primary">Crear copia privada</button>
    </form>
    @if ($record->professional_profile_id === $profile->id)
        <form method="POST" action="{{ route('professional.templates.withdraw', $record) }}">@csrf @method('DELETE')
            <button class="button button-secondary">Retirar del catálogo</button>
        </form>
    @endif
    <a href="{{ route('professional.templates.index') }}">Volver al catálogo</a>
@endsection
