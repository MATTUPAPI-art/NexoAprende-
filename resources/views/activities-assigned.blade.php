@extends('questionnaires.layout')

@section('title', 'Actividades asignadas')

@section('content')
    <h1>Actividades asignadas</h1>
    <p>{{ $profile->name }}</p>
    @forelse ($assignments as $assignment)
        <article class="card">
            <h2>{{ $activities[$assignment->activity_code]['name'] }}</h2>
            @if (filled($assignment->instructions))
                <p style="white-space: pre-wrap">{{ $assignment->instructions }}</p>
            @endif
            @if ($assignment->wasCompleted())
                <p>Completada el {{ $assignment->completed_at->format('d/m/Y') }}.</p>
            @else
                <a class="button button-primary" href="{{ route($activities[$assignment->activity_code]['route'], [$profile, 'assignment' => $assignment->id]) }}">Iniciar actividad</a>
            @endif
        </article>
    @empty
        <p>Aún no hay actividades asignadas para este perfil.</p>
    @endforelse
    {{ $assignments->links() }}
@endsection
