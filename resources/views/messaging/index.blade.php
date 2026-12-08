@extends('auth.layout')

@section('title', 'Mensajes educativos')

@section('content')
<main class="security-layout" data-private-messaging>
    <a href="{{ route('dashboard') }}">Volver al panel</a>
    <h1>Mensajes educativos</h1>
    @forelse ($threads as $thread)
        <p class="card"><a href="{{ route('educational-messages.show', $thread->id) }}">{{ $thread->student_name }} · {{ $thread->professional_name }}</a></p>
    @empty
        <p>No hay conversaciones activas. El tutor puede habilitarlas desde Profesionales para un perfil con permiso de progreso vigente.</p>
    @endforelse
    {{ $threads->links() }}
</main>
@include('partials.messaging-cache-guard')
@endsection
