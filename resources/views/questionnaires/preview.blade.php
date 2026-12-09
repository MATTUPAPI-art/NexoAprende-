<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    @include('partials.color-mode')
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Vista previa | Lúmina</title>
    @vite(['resources/css/questionnaire-builder.css', 'resources/js/questionnaire-preview.js'])
    @vite(['resources/css/questionnaire-reading.css', 'resources/js/questionnaire-progress.js'])
</head>
<body>
<main class="preview-page questionnaire-reading" id="questionnaire-preview" data-questionnaire-reading>
    <header class="reading-intro">
        <p class="section-label">Vista previa educativa</p>
        @include('questionnaires.reading-intro')
        <p class="preview-notice">
            Modo de prueba. Las respuestas permanecen en esta página.
            @if ($version)
                Versión histórica {{ $version->number }}.
            @else
                Se muestra el borrador guardado al abrir la página. Los cambios pendientes permanecen en el editor.
            @endif
        </p>
        <a class="btn btn-secondary" href="{{ route('professional.questionnaires.builder', $questionnaire) }}">Regresar al editor</a>
        @if ($version)
            <a class="btn btn-secondary" href="{{ route('professional.questionnaires.versions.index', $questionnaire) }}">Historial</a>
        @endif
    </header>
    @include('questionnaires.reading-progress')

    @forelse ($snapshot['questions'] as $question)
        @php
            $id = 'preview-'.$question['id'];
            $type = $question['type'];
            $settings = $question['settings'] ?? [];
            $optional = !$question['required'];
        @endphp
        <fieldset class="builder-card preview-question reading-question" data-type="{{ $type }}" data-required="{{ $optional ? 'false' : 'true' }}" data-answer-group>
            <legend>{{ $loop->iteration }}. {{ $question['text'] }}
                @unless ($optional)<span class="preview-required">Obligatoria</span>@endunless
            </legend>
            @if ($question['image'] && isset($urls[$question['image']]))
                <img class="question-image" src="{{ $urls[$question['image']] }}" alt="Imagen de apoyo de la pregunta">
            @endif

            @if ($type === 'long_text')
                <label class="sr-only" for="{{ $id }}">Respuesta larga</label>
                <textarea id="{{ $id }}" rows="4" maxlength="4000" @required(!$optional)></textarea>
            @elseif (in_array($type, ['single_choice', 'multiple_choice', 'image_choice'], true))
                <div class="{{ $type === 'image_choice' ? 'preview-image-options' : 'preview-options' }}">
                    @foreach ($question['options'] as $option)
                        <label class="preview-option">
                            <input type="{{ $type === 'multiple_choice' ? 'checkbox' : 'radio' }}" name="{{ $id }}"
                                   value="{{ $option['id'] }}" @required(!$optional && $type !== 'multiple_choice')>
                            <span>{{ $option['text'] }}</span>
                            @if ($option['image'] && isset($urls[$option['image']]))
                                <img class="option-image" src="{{ $urls[$option['image']] }}" alt="" loading="lazy">
                            @endif
                        </label>
                    @endforeach
                </div>
            @elseif ($type === 'dropdown')
                <label class="sr-only" for="{{ $id }}">Selecciona una opción</label>
                <select id="{{ $id }}" @required(!$optional)>
                    <option value="">Selecciona una opción</option>
                    @foreach ($question['options'] as $option)
                        <option value="{{ $option['id'] }}">{{ $option['text'] }}</option>
                    @endforeach
                </select>
                @foreach ($question['options'] as $option)
                    @if ($option['image'] && isset($urls[$option['image']]))
                        <figure class="preview-option-figure">
                            <img class="option-image" src="{{ $urls[$option['image']] }}" alt="">
                            <figcaption>{{ $option['text'] }}</figcaption>
                        </figure>
                    @endif
                @endforeach
            @elseif (in_array($type, ['linear_scale', 'rating'], true))
                @php
                    $min = $type === 'rating' ? 1 : max(0, min(1, (int) ($settings['min'] ?? 1)));
                    $max = $type === 'rating' ? max(3, min(10, (int) ($settings['stars'] ?? 5)))
                        : max(2, min(10, (int) ($settings['max'] ?? 5)));
                @endphp
                @if ($type === 'linear_scale' && (!empty($settings['min_label']) || !empty($settings['max_label'])))
                    <p>{{ $min }}: {{ $settings['min_label'] ?? '' }} · {{ $max }}: {{ $settings['max_label'] ?? '' }}</p>
                @endif
                <div class="preview-scale">
                    @foreach (range($min, $max) as $value)
                        <label class="preview-option">
                            <input type="radio" name="{{ $id }}" value="{{ $value }}" @required(!$optional)>
                            <span>{{ $type === 'rating' ? ($value === 1 ? '1 estrella' : $value.' estrellas') : $value }}</span>
                        </label>
                    @endforeach
                </div>
            @else
                @php $htmlType = in_array($type, ['date', 'time'], true) ? $type : 'text'; @endphp
                <label class="sr-only" for="{{ $id }}">Respuesta</label>
                <input id="{{ $id }}" type="{{ $htmlType }}" @if ($htmlType === 'text') maxlength="1000" @endif @required(!$optional)>
            @endif
        </fieldset>
    @empty
        <p class="builder-card">Este cuestionario todavía no tiene preguntas.</p>
    @endforelse

    @if ($snapshot['questions'])
        <div class="btn-group">
            <button type="button" class="btn btn-primary" id="preview-check" disabled>Comprobar respuestas de prueba</button>
            <button type="button" class="btn btn-secondary" id="preview-reset" disabled>Reiniciar respuestas de prueba</button>
        </div>
        <p id="preview-status" role="status"></p>
    @endif
</main>
</body>
</html>
