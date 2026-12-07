@extends('auth.layout')

@section('title', 'Ayuda de Lúmina')

@section('content')
<main class="security-layout">
    <h1>Ayuda de Lúmina</h1>
    <x-foxy message="Pregúntame por actividades, estrategias de práctica o cómo usar Lúmina. Evita nombres, historiales e información personal. Foxy ofrece orientación educativa general." />
    <section class="card" id="conversation" aria-labelledby="foxy-conversation-title">
        <h2 id="foxy-conversation-title">Conversar con Foxy</h2>
        <p>Las respuestas de IA se generan con Ollama local. Se conservan hasta tres intercambios en esta sesión durante 20 minutos.</p>
        @if ($history)
            <ol class="foxy-transcript" aria-label="Conversación">
                @foreach ($history as $turn)
                    <li><p><strong>Tú:</strong> {{ $turn['question'] }}</p><p><strong>Foxy · IA local:</strong> {{ $turn['answer'] }}</p></li>
                @endforeach
            </ol>
        @endif
        @if ($chatStatus)
            <p role="status">{{ $chatStatus['text'] }}</p>
        @endif
        <form method="POST" action="{{ route('foxy.chat') }}" data-foxy-chat>
            @csrf
            <div class="field">
                <label for="foxy-question">Escribe tu pregunta educativa</label>
                <textarea id="foxy-question" name="question" rows="3" minlength="3" maxlength="400" required></textarea>
                @error('question') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>
            <button class="button-primary" type="submit">Enviar pregunta</button>
            <p data-foxy-progress role="status" hidden>Foxy está preparando una respuesta…</p>
        </form>
        <form method="POST" action="{{ route('foxy.reset') }}">
            @csrf
            @method('DELETE')
            <button class="button-secondary">Nueva conversación</button>
        </form>
    </section>
    <form class="card" method="POST" action="{{ route('foxy.help') }}">
        @csrf
        <h2>Ayudas locales rápidas</h2>
        <div class="field">
            <label for="scenario">Tema</label>
            <select id="scenario" name="scenario" required>
                @foreach ($situations as $key => [$label])
                    <option value="{{ $key }}" @selected(old('scenario', $scenario) === $key)>{{ $label }}</option>
                @endforeach
            </select>
            @error('scenario') <p class="field-error" role="alert">{{ $message }}</p> @enderror
        </div>
        <button class="button-primary">Consultar</button>
    </form>
    @if ($answer)
        <div role="status"><x-foxy :message="$answer['text']" state="answer" /></div>
    @endif
    <p><a href="{{ route('dashboard') }}">Volver al panel</a></p>
</main>
<script>
    const chatForm = document.querySelector('[data-foxy-chat]');
    const questionInput = chatForm.querySelector('textarea');
    const chatButton = chatForm.querySelector('button');
    const chatProgress = chatForm.querySelector('[data-foxy-progress]');
    questionInput.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
            event.preventDefault();
            if (!chatButton.disabled) chatForm.requestSubmit();
        }
    });
    chatForm.addEventListener('submit', () => {
        chatButton.disabled = true;
        chatProgress.hidden = false;
    });
    window.addEventListener('pageshow', () => {
        chatButton.disabled = false;
        chatProgress.hidden = true;
    });
</script>
@endsection
