@extends('auth.layout')

@section('title', $mode)

@section('content')
<main class="security-layout">
    <h1>{{ $mode }} · Nivel {{ $run->level }}</h1>
    @if ($result)
        <section class="card">
            <h2>{{ $result->completed ? 'Nivel completado' : 'Puedes volver a intentarlo' }}</h2>
            <p>{{ $result->correct_answers }} aciertos, {{ $result->errors }} errores y {{ $result->hints_used }} ayudas.</p>
            <p>Para completar un nivel, acierta al menos tres de cada cuatro preguntas. Las pistas y el tiempo no limitan el avance.</p>
            @if ($nextLevel)
                <form method="POST" action="{{ route('student.games.start', $profile) }}">
                    @csrf
                    <input type="hidden" name="game" value="{{ $run->game }}">
                    <input type="hidden" name="level" value="{{ $nextLevel }}">
                    <button class="button-primary">Jugar nivel {{ $nextLevel }}</button>
                </form>
            @endif
            @if ((!$run->activity_assignment_id && $freePlay) || ($run->activity_assignment_id && !$result->completed))
                <form method="POST" action="{{ route('student.games.start', $profile) }}">
                    @csrf
                    <input type="hidden" name="game" value="{{ $run->game }}">
                    <input type="hidden" name="level" value="{{ $run->level }}">
                    <input type="hidden" name="assignment" value="{{ $run->activity_assignment_id }}">
                    <button class="button-secondary">Repetir nivel</button>
                </form>
            @endif
        </section>
    @elseif ($card)
        <section class="card">
            <p>Pregunta {{ $run->step + 1 }} de {{ count($run->cards) }}</p>
            <form method="POST" action="{{ route('student.games.step', [$profile, $run]) }}">
                @csrf
                <input type="hidden" name="step" value="{{ $run->step }}">
                @if ($card['preview'] && !$run->ready)
                    <p>Observa estos elementos antes de continuar.</p>
                    <p>{{ $card['preview'] }}</p>
                    <button name="action" value="ready" class="button-primary">Continuar</button>
                @else
                    <fieldset>
                        <legend>{{ $card['prompt'] }}</legend>
                        @if (isset($card['picture']))
                            <p class="level-picture" role="img" aria-label="{{ $card['picture_description'] }}">{{ $card['picture'] }}</p>
                        @endif
                        @foreach ($card['options'] as $index => $option)
                            <div><label><input type="radio" name="choice" value="{{ $index }}" required> {{ $option }}</label></div>
                        @endforeach
                    </fieldset>
                    @if ($run->hinted)
                        <div role="status"><x-foxy :message="trim($card['hint'].' '.($card['preview'] ?? ''))" state="hint" /></div>
                    @else
                        <button name="action" value="hint" formnovalidate class="button-secondary">Ver pista</button>
                    @endif
                    <button name="action" value="answer" class="button-primary">Responder</button>
                @endif
            </form>
        </section>
    @endif
    <p><a href="{{ route('student.games.index', $profile) }}">Volver al catálogo</a></p>
</main>
@endsection
