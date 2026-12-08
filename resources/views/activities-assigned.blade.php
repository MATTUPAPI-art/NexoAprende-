@extends('questionnaires.layout')

@section('title', 'Actividades asignadas')

@push('styles')
    .page-intro { margin-bottom: 1.5rem; }
    .page-intro h1 { margin-bottom: .15rem; }
    .page-intro p { margin: 0; color: var(--muted); font-size: .92rem; }
    .assignments-grid { display: grid; gap: 14px; }
    article.card { padding: 22px 26px; display: grid; gap: .5rem; }
    article.card h2 { margin: 0; font-size: 1.1rem; color: var(--text); }
    article.card > p { margin: 0; color: var(--muted); font-size: .88rem; line-height: 1.55; }
    .completed-badge {
        display: inline-flex; align-items: center; gap: 5px;
        padding: 4px 11px; border-radius: 999px;
        background: var(--primary-soft); color: var(--primary-dark);
        font-size: .8rem; font-weight: 700;
    }
    article.card form { margin-top: .25rem; }
@endpush

@section('content')
    <div class="page-intro">
        <h1>Actividades asignadas</h1>
        <p>{{ $profile->name }}</p>
    </div>
    <div class="assignments-grid">
    @forelse ($assignments as $assignment)
        <article class="card">
            <h2>{{ $activities[$assignment->activity_code]['name'] }}</h2>
            @if (filled($assignment->instructions))
                <p style="white-space: pre-wrap">{{ $assignment->instructions }}</p>
            @endif
            @if ($assignment->wasCompleted())
                <p><span class="completed-badge">Completada el {{ $assignment->completed_at->format('d/m/Y') }}</span></p>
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
        <p class="card empty-state" style="padding:2rem;text-align:center;color:var(--muted)">Aún no hay actividades asignadas para este perfil.</p>
    @endforelse
    </div>
    {{ $assignments->links() }}
@endsection
