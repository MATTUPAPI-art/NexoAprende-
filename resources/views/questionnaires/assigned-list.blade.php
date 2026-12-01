@extends('questionnaires.layout')

@section('title', 'Cuestionarios asignados')

@section('content')
    <h1>Cuestionarios asignados</h1>
    <p>{{ $profile->name }}</p>
    <a class="button button-secondary" href="{{ route('dashboard') }}">Regresar al panel</a>
    <ul>
        @forelse ($assignments as $assignment)
            <li>
                <a href="{{ route('assigned-questionnaires.show', $assignment) }}">{{ $assignment->version->snapshot['title'] }}</a>
                · {{ $assignment->isCompleted() ? 'Respondido' : 'Pendiente' }}
            </li>
        @empty
            <li>No hay cuestionarios disponibles para este perfil.</li>
        @endforelse
    </ul>
    {{ $assignments->links() }}
@endsection
