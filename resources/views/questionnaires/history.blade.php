@extends('questionnaires.layout')

@section('navigation')
    @include('partials.dashboard-nav')
@endsection

@section('title', 'Historial de versiones')

@section('content')
    <h1>Historial de versiones</h1>
    <p>{{ $questionnaire->title }}</p>
    <a class="button button-secondary" href="{{ route('professional.questionnaires.builder', $questionnaire) }}">Regresar al editor</a>
    <ul>
        @forelse ($versions as $version)
            <li>
                <a href="{{ route('professional.questionnaires.versions.show', [$questionnaire, $version]) }}">Versión {{ $version->number }}</a>
                @if ($version->published_at)
                    · {{ $version->published_at->format('d/m/Y H:i') }} UTC
                    · {{ $version->audience === 'assigned' ? 'Asignada' : 'Privada' }}
                    @if ($latest?->id === $version->id)
                        · {{ $questionnaire->archived_at ? 'Archivada' : 'Vigente' }}
                    @endif
                @else
                    · Captura de transición {{ $version->captured_at->format('d/m/Y H:i') }} UTC
                @endif
            </li>
        @empty
            <li>Este cuestionario aún no tiene versiones.</li>
        @endforelse
    </ul>
    {{ $versions->links() }}
@endsection
