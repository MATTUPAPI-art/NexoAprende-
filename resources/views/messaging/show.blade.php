@extends('auth.layout')

@section('title', 'Conversación educativa')

@section('content')
<main class="security-layout" data-private-messaging>
    <a href="{{ route('educational-messages.index') }}">Volver a mensajes educativos</a>
    <h1>{{ $conversation->student_name }} · {{ $conversation->professional_name }}</h1>
    <p>Comparte observaciones educativas y acuerdos. Evita incluir diagnósticos, direcciones u otros datos privados.</p>
    @if ($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
    <form class="card" method="POST" action="{{ route('educational-messages.send', $conversation->id) }}">
        @csrf
        @if (auth()->user()->isProfessional())
            <label for="message-kind">Tipo</label>
            <select id="message-kind" name="kind"><option value="message">Mensaje</option><option value="observation">Observación educativa</option><option value="encouragement">Sugerencia de reconocimiento</option></select>
        @else
            <input type="hidden" name="kind" value="message">
        @endif
        <label for="educational-message">Mensaje</label>
        <textarea id="educational-message" name="message" rows="4" maxlength="1200" required></textarea>
        <button type="submit">Enviar</button>
    </form>
    <section aria-label="Mensajes recientes">
        @forelse ($messages as $entry)
            <article class="card">
                <small>{{ $entry->sender_id == auth()->id() ? 'Tú' : (auth()->user()->isTutor() ? $conversation->professional_name : 'Tutor') }}
                    · {{ match ($entry->kind) { 'observation' => 'Observación', 'encouragement' => 'Reconocimiento', default => 'Mensaje' } }}
                    · {{ \Illuminate\Support\Carbon::parse($entry->created_at)->timezone('America/La_Paz')->format('d/m/Y H:i') }}</small>
                <p style="white-space:pre-wrap;overflow-wrap:anywhere">{{ \Illuminate\Support\Facades\Crypt::decryptString($entry->body) }}</p>
            </article>
        @empty
            <p>Aún no hay mensajes.</p>
        @endforelse
    </section>
    {{ $messages->links() }}
    @if (auth()->user()->isTutor())
        <form method="POST" action="{{ route('educational-messages.close', $conversation->id) }}">
            @csrf
            @method('DELETE')
            <button class="button-secondary" type="submit">Revocar solo la mensajería</button>
        </form>
    @endif
</main>
@include('partials.messaging-cache-guard')
@endsection
