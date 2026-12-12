@extends('questionnaires.layout')

@section('navigation')
    @include('partials.dashboard-nav')
@endsection
@section('title', 'Plantillas de la comunidad')
@section('content')
    <h1>Plantillas de la comunidad profesional</h1>
    <p>Consulta recursos de otros profesionales verificados y adapta una copia privada.</p>
    <section class="card"><h2>Catálogo</h2><ul>
        @forelse ($catalog as $item)
            <li><a href="{{ route('professional.templates.show', $item) }}">{{ $item->title }}</a></li>
        @empty
            <li>Todavía no hay plantillas compartidas.</li>
        @endforelse
    </ul>@include('partials.family-pagination', ['pages' => $catalog->withQueryString()])</section>
    <section class="card"><h2>Compartir un recurso propio</h2><ul>
        @forelse ($drafts as $draft)
            <li><a href="{{ route('professional.templates.review', $draft) }}">Revisar {{ $draft->title }}</a></li>
        @empty
            <li>Crea un cuestionario con preguntas educativas y sin asignar para compartirlo aquí.</li>
        @endforelse
    </ul>@include('partials.family-pagination', ['pages' => $drafts->withQueryString()])</section>
@endsection
