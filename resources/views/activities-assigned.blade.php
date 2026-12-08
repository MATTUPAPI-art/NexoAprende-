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
                @if ($assignment->target_level)
                    <form method="POST" action="{{ route('student.games.start', $profile) }}">
                        @csrf
                        <input type="hidden" name="game" value="{{ $assignment->activity_code }}">
                        <input type="hidden" name="level" value="{{ $assignment->target_level }}">
                        <input type="hidden" name="assignment" value="{{ $assignment->id }}">
                        <button class="button-primary">Iniciar nivel {{ $assignment->target_level }}</button>
                    </form>
                @elseif (isset($activities[$assignment->activity_code]['route']))
                    <a class="button button-primary" href="{{ route($activities[$assignment->activity_code]['route'], [$profile, 'assignment' => $assignment->id]) }}">Iniciar actividad</a>
                @endif
            @endif
        </article>
    @empty
        <p>Aún no hay actividades asignadas para este perfil.</p>
    @endforelse
    {{ $assignments->links() }}
@endsection
