@extends('questionnaires.layout')

@section('title', $snapshot['title'])

@section('content')
    @vite(['resources/css/questionnaire-reading.css', 'resources/js/questionnaire-progress.js'])
    <div class="questionnaire-reading" data-questionnaire-reading>
    <nav class="reading-actions" aria-label="Navegación del cuestionario"><a class="button button-secondary" href="{{ auth()->user()->isTutor()
        ? route('assigned-questionnaires.index', $assignment->child_profile_id)
        : route('professional.questionnaires.edit', $assignment->questionnaire_id) }}">Volver a cuestionarios</a></nav>
    <header class="reading-intro">
        <p class="eyebrow">Versión {{ $assignment->version->number }}</p>
        @include('questionnaires.reading-intro')
    </header>

    @if ($submission)
        <h2>Respuestas registradas</h2>
        <p>Preguntas respondidas: {{ count($submission->answers) }} de {{ count($snapshot['questions']) }}.</p>
    @elseif ($assignment->isCompleted())
        <p>La asignación ya figura como completada.</p>
    @else
        @include('questionnaires.reading-progress')
        <form method="POST" action="{{ route('assigned-questionnaires.store', $assignment) }}">
            @csrf
    @endif

    @error('answers') <p role="alert">{{ $message }}</p> @enderror
    @foreach ($snapshot['questions'] as $question)
        @php
            $id = 'answer-'.$question['id'];
            $name = 'answers['.$question['id'].']';
            $errorKey = 'answers.'.$question['id'];
            $type = $question['type'];
            $required = $question['required'];
            $answer = $submission?->answers[$question['id']] ?? null;
            $current = $attempt[$question['id']] ?? null;
        @endphp
        <fieldset class="reading-question" data-answer-group>
            <legend>{{ $loop->iteration }}. {{ $question['text'] }} @if ($required)<small>· Obligatoria</small>@endif</legend>
            @if ($question['image'])
                <img width="160" src="{{ route('assigned-questionnaires.image', [$assignment, $question['image']]) }}" alt="Imagen de apoyo">
            @endif
            @if ($submission || $assignment->isCompleted())
                @if (filled($question['options']) && $answer !== null)
                    <ul>
                        @foreach ($question['options'] as $option)
                            @if (in_array($option['id'], (array) $answer, true))<li>{{ $option['text'] }}</li>@endif
                        @endforeach
                    </ul>
                @else
                    <p class="reading-answer">{{ $answer ?? 'Sin respuesta' }}</p>
                @endif
            @elseif (in_array($type, ['single_choice', 'image_choice', 'multiple_choice'], true))
                @foreach ($question['options'] as $option)
                    <label class="reading-choice">
                        <input type="{{ $type === 'multiple_choice' ? 'checkbox' : 'radio' }}"
                            name="{{ $name }}{{ $type === 'multiple_choice' ? '[]' : '' }}" value="{{ $option['id'] }}"
                            @checked(in_array($option['id'], array_map(fn ($value) => is_scalar($value) ? (int) $value : null, (array) $current), true))
                            @required($required && $type !== 'multiple_choice')
                            @if ($errors->has($errorKey)) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
                        {{ $option['text'] }}
                        @if ($option['image'])
                            <img width="100" src="{{ route('assigned-questionnaires.image', [$assignment, $option['image']]) }}" alt="">
                        @endif
                    </label>
                @endforeach
            @elseif (in_array($type, ['dropdown', 'linear_scale', 'rating'], true))
                @php
                    $choices = match ($type) {
                        'linear_scale' => array_map(fn ($n) => ['id' => $n, 'text' => $n], range($question['settings']['min'] ?? 1, $question['settings']['max'] ?? 5)),
                        'rating' => array_map(fn ($n) => ['id' => $n, 'text' => $n === 1 ? '1 estrella' : $n.' estrellas'], range(1, $question['settings']['stars'] ?? 5)),
                        default => $question['options'],
                    };
                @endphp
                @if ($type === 'dropdown')
                <label for="{{ $id }}">Selecciona un valor</label>
                <select id="{{ $id }}" name="{{ $name }}" @required($required)
                    @if ($errors->has($errorKey)) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
                    <option value="">Selecciona</option>
                    @foreach ($choices as $choice)
                        <option value="{{ $choice['id'] }}" @selected(is_scalar($current) && (string) $current === (string) $choice['id'])>{{ $choice['text'] }}</option>
                    @endforeach
                </select>
                @else
                    @if ($type === 'linear_scale' && (filled($question['settings']['min_label'] ?? null) || filled($question['settings']['max_label'] ?? null)))
                        <p>{{ $question['settings']['min_label'] ?? '' }} · {{ $question['settings']['max_label'] ?? '' }}</p>
                    @endif
                    <div class="reading-scale">
                        @foreach ($choices as $choice)
                            <label class="reading-choice">
                                <input type="radio" name="{{ $name }}" value="{{ $choice['id'] }}" @required($required)
                                    @checked(is_scalar($current) && (string) $current === (string) $choice['id'])
                                    @if ($errors->has($errorKey)) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
                                <span>{{ $choice['text'] }}</span>
                            </label>
                        @endforeach
                    </div>
                @endif
            @else
                <label for="{{ $id }}">Respuesta</label>
                @if ($type === 'long_text')
                    <textarea id="{{ $id }}" name="{{ $name }}" maxlength="4000" @required($required)
                        @if ($errors->has($errorKey)) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>{{ is_string($current) ? $current : '' }}</textarea>
                @else
                    <input id="{{ $id }}" name="{{ $name }}" type="{{ in_array($type, ['date', 'time'], true) ? $type : 'text' }}"
                        value="{{ is_string($current) ? $current : '' }}" maxlength="1000" @required($required)
                        @if ($errors->has($errorKey)) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
                @endif
            @endif
            @error($errorKey) <p id="{{ $id }}-error" role="alert">{{ $message }}</p> @enderror
        </fieldset>
    @endforeach
    @if (!$submission && !$assignment->isCompleted())
        <div class="reading-actions"><button class="button button-primary" type="submit">Guardar respuestas</button></div>
        </form>
    @endif
    </div>
@endsection
