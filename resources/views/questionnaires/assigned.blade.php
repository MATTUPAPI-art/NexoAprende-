@extends('questionnaires.layout')

@section('title', $snapshot['title'])

@section('content')
    <a class="button button-secondary" href="{{ auth()->user()->isTutor()
        ? route('assigned-questionnaires.index', $assignment->child_profile_id)
        : route('professional.questionnaires.edit', $assignment->questionnaire_id) }}">Regresar</a>
    <h1>{{ $snapshot['title'] }}</h1>
    <p>Versión {{ $assignment->version->number }}</p>
    @if (filled($snapshot['description']))<p>{{ $snapshot['description'] }}</p>@endif
    @if (filled($snapshot['instructions']))<p>{{ $snapshot['instructions'] }}</p>@endif

    @if ($submission)
        <h2>Respuestas registradas</h2>
        <p>Preguntas respondidas: {{ count($submission->answers) }} de {{ count($snapshot['questions']) }}.</p>
    @elseif ($assignment->isCompleted())
        <p>La asignación ya figura como completada.</p>
    @else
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
        <fieldset class="card" style="margin-block: 1rem">
            <legend>{{ $question['text'] }} @if ($required)<small>· Obligatoria</small>@endif</legend>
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
                    <p>{{ $answer ?? 'Sin respuesta' }}</p>
                @endif
            @elseif (in_array($type, ['single_choice', 'image_choice', 'multiple_choice'], true))
                @foreach ($question['options'] as $option)
                    <label style="display: block; margin-block: .5rem">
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
                <label for="{{ $id }}">Selecciona un valor</label>
                <select id="{{ $id }}" name="{{ $name }}" @required($required)
                    @if ($errors->has($errorKey)) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
                    <option value="">Selecciona</option>
                    @foreach ($choices as $choice)
                        <option value="{{ $choice['id'] }}" @selected(is_scalar($current) && (string) $current === (string) $choice['id'])>{{ $choice['text'] }}</option>
                    @endforeach
                </select>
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
        <button class="button button-primary" type="submit">Guardar respuestas</button>
        </form>
    @endif
@endsection
