@extends('questionnaires.layout')

@section('navigation')
    @include('partials.dashboard-nav')
@endsection
@section('title', 'Respuestas')
@section('content')
    <p><a href="{{ route('professional.questionnaires.builder', $questionnaire) }}">Volver al editor</a></p>
    <h1>Respuestas · {{ $questionnaire->title }}</h1>
    @if ($state === 'draft')
        <p>El cuestionario sigue como borrador. Publica una versión asignable antes de recibir respuestas.</p>
    @elseif ($state === 'restricted')
        <p>Las respuestas existentes requieren autorización vigente para consultar cuestionarios.</p>
    @elseif ($state === 'empty')
        <p>Todavía no hay respuestas entregadas para consultar.</p>
    @else
        <ul>
            @foreach ($assignments as $assignment)
                <li><a href="{{ route('professional.questionnaires.results.show', $assignment) }}">{{ $assignment->childProfile->name }}</a>
                    · {{ $assignment->version->snapshot['title'] }} · {{ $assignment->response->submitted_at->format('d/m/Y H:i') }}</li>
            @endforeach
        </ul>
        {{ $assignments->links() }}
    @endif
@endsection
