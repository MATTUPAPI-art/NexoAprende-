<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Editor de cuestionarios | Lúmina</title>

    @vite([
        'resources/css/questionnaire-builder.css',
        'resources/js/questionnaire-builder.js'
    ])
</head>

<body>

    <header class="builder-header">

        <div class="header-brand">

            <a class="brand-icon"
               href="{{ route('professional.questionnaires.index') }}"
               aria-label="Volver a cuestionarios">
                L
            </a>

            <div>
                <strong>Lúmina</strong>
                <span>Editor de cuestionarios</span>
            </div>

        </div>

        <div class="header-actions">

            <span class="save-status" role="status">
                {{ $contentLocked ? 'Contenido bloqueado por asignaciones' : 'Preparando editor…' }}
            </span>

            <a class="btn btn-secondary"
               href="{{ route(
                   'professional.questionnaires.edit',
                   $questionnaire
               ) }}">
                Datos generales y asignaciones
            </a>

            <button class="btn btn-secondary"
                    id="preview-button"
                    type="button"
                    disabled>
                Vista previa
            </button>

            <button class="btn btn-primary"
                    id="publish-button"
                    type="button"
                    disabled>
                Publicar
            </button>

        </div>

    </header>

    <nav class="builder-tabs"
         aria-label="Secciones del editor">

        <button type="button" class="tab active">
            Preguntas
        </button>

        <button type="button" class="tab" disabled>
            Respuestas
        </button>

        <button type="button" class="tab" disabled>
            Configuración
        </button>

    </nav>

    <main class="builder-workspace"
          id="questionnaire-builder"
          data-content-locked="{{ $contentLocked ? 'true' : 'false' }}"
          data-question-image-url="{{ route(
              'professional.questionnaires.questions.image.show',
              [$questionnaire, '__question__']
          ) }}"
          data-option-image-url="{{ route(
              'professional.questionnaires.questions.options.image.show',
              [$questionnaire, '__question__', '__option__']
          ) }}"
          data-questionnaire-id="{{ $questionnaire->id }}"
          data-store-url="{{ route(
              'professional.questionnaires.questions.store',
              $questionnaire
          ) }}">

        <div class="builder-content">
            @if ($contentLocked)
                <p class="builder-card">
                    Puedes consultar este cuestionario. Para editarlo, primero deben retirarse las asignaciones pendientes que corresponda.
                </p>
            @endif

            <section class="builder-card title-card">

                <span class="section-label">
                    INFORMACIÓN GENERAL
                </span>

                <label class="sr-only" for="builder-title">
                    Título del cuestionario
                </label>

                <input
                    id="builder-title"
                    class="questionnaire-title"
                    type="text"
                    maxlength="120"
                    value="{{ $questionnaire->title }}"
                    readonly
                >

                <label class="sr-only" for="builder-description">
                    Descripción
                </label>

                <textarea
                    id="builder-description"
                    class="questionnaire-description"
                    placeholder="Descripción del cuestionario"
                    maxlength="1000"
                    readonly
                >{{ $questionnaire->description }}</textarea>

                <label class="sr-only" for="builder-instructions">
                    Instrucciones
                </label>

                <textarea
                    id="builder-instructions"
                    class="questionnaire-description"
                    placeholder="Instrucciones para responder"
                    maxlength="1500"
                    readonly
                >{{ $questionnaire->instructions }}</textarea>

                <div class="title-footer">

                    <span class="visibility-status">
                        {{ $questionnaire->visibilityLabel() }}
                    </span>

                    <span id="question-counter">
                        {{ $questionnaire->questions->count() }}
                        preguntas
                    </span>

                </div>

            </section>

            <section id="questions-container"
                     aria-label="Preguntas del cuestionario">

                @forelse ($questionnaire->questions as $question)

                    <article
                        class="builder-card question-card"
                        data-question-id="{{ $question->id }}"
                        data-revision="{{ $question->editorRevision() }}"
                        data-update-url="{{ route(
    'professional.questionnaires.questions.update',
    [$questionnaire, $question]
) }}"
data-question-type="{{ $question->question_type }}"
data-settings="{{ json_encode($question->settings) }}"
data-options="{{ json_encode(
    $question->options->map(fn ($option) => [
        'id' => $option->id,
        'text' => $option->option_text,
    ])->values()
) }}"
                    >

                        <div class="drag-handle"
                             aria-hidden="true">
                            ⠿
                        </div>

                        <div class="question-top">

                            <span class="section-label">
                                Pregunta {{ $loop->iteration }}
                            </span>

                            <span class="question-type">
                                {{ $question->typeLabel() }}
                            </span>

                        </div>

                        <div class="question-main">

                            <label
                                class="sr-only"
                                for="question-{{ $question->id }}">
                                Texto de la pregunta
                            </label>

                            <textarea
    id="question-{{ $question->id }}"
    class="question-text"
    maxlength="1000"
    placeholder="Escribe tu pregunta"
    required
    readonly
>{{ $question->question_text }}</textarea>

                        </div>

                        @if ($question->hasImage())

                            <img
                                class="question-image"
                                src="{{ route(
                                    'professional.questionnaires.questions.image.show',
                                    [$questionnaire, $question]
                                ) }}"
                                alt="Imagen de apoyo de la pregunta"
                                loading="lazy"
                            >

                        @endif

                        @if ($question->usesOptions())

                            <div class="question-options">

                                @foreach ($question->options as $option)

                                    <div
                                        class="option-row"
                                        data-option-id="{{ $option->id }}"
                                    >

                                        <span class="option-marker"
                                              aria-hidden="true">

                                            {{ $question->question_type
                                                === 'multiple_choice'
                                                ? '□'
                                                : '○' }}

                                        </span>

                                        <div class="option-content">

                                            <span>
                                                {{ $option->option_text }}
                                            </span>

                                            @if ($option->hasImage())

                                                <img
                                                    class="option-image"
                                                    src="{{ route(
                                                        'professional.questionnaires.questions.options.image.show',
                                                        [
                                                            $questionnaire,
                                                            $question,
                                                            $option
                                                        ]
                                                    ) }}"
                                                    alt="{{ $option->option_text }}"
                                                    loading="lazy"
                                                >

                                            @endif

                                        </div>

                                    </div>

                                @endforeach

                            </div>

                        @else

                            @switch($question->question_type)

                                @case('long_text')

                                    <div class="answer-placeholder long">
                                        Respuesta larga
                                    </div>

                                    @break

                                @case('linear_scale')

                                    <div class="scale-preview">

                                        @for (
                                            $number = $question->settings['min'] ?? 1;
                                            $number <= ($question->settings['max'] ?? 5);
                                            $number++
                                        )

                                            <span>
                                                {{ $number }}
                                                <br>
                                                ○
                                            </span>

                                        @endfor

                                    </div>

                                    <div class="scale-labels">

                                        <span>
                                            {{ $question->settings['min_label'] ?? '' }}
                                        </span>

                                        <span>
                                            {{ $question->settings['max_label'] ?? '' }}
                                        </span>

                                    </div>

                                    @break

                                @case('rating')

                                    <div class="rating-preview">

                                        @for (
                                            $star = 0;
                                            $star < ($question->settings['stars'] ?? 5);
                                            $star++
                                        )
                                            ☆
                                        @endfor

                                    </div>

                                    @break

                                @case('date')

                                    <div class="answer-placeholder">
                                        dd/mm/aaaa
                                    </div>

                                    @break

                                @case('time')

                                    <div class="answer-placeholder">
                                        hh:mm
                                    </div>

                                    @break

                                @default

                                    <div class="answer-placeholder">
                                        Respuesta corta
                                    </div>

                            @endswitch

                        @endif

                        <footer class="question-footer">

                            <button class="icon-button"
                                    type="button"
                                    title="Duplicar pregunta"
                                    disabled>
                                Duplicar
                            </button>

                            <button class="icon-button"
                                    type="button"
                                    title="Eliminar pregunta"
                                    disabled>
                                Eliminar
                            </button>

                            <span class="footer-divider"></span>

                            <label class="required-switch">

                                Obligatoria

                                <input
    type="checkbox"
    @checked($question->is_required)
    disabled
>

                            </label>

                        </footer>

                    </article>

                @empty

                    <div class="builder-card empty-state"
                         id="empty-questions">

                        <span class="empty-icon">+</span>

                        <h2>Comienza tu cuestionario</h2>

                        <p>
                            Aquí aparecerán las preguntas
                            de tu actividad educativa.
                        </p>

                    </div>

                @endforelse

            </section>

            <button
    class="add-question-button"
    id="add-question-button"
    type="button"
    disabled
>
    + Agregar pregunta
</button>

            <p class="educational-notice">
                Lúmina · Herramienta de acompañamiento
                educativo. No realiza diagnósticos clínicos.
            </p>

        </div>

        <aside class="floating-toolbar"
       aria-label="Herramientas del editor">

    <button
        id="toolbar-add-question"
        type="button"
        title="Agregar pregunta"
        aria-label="Agregar pregunta"
        disabled
    >
        +
    </button>



            <button type="button"
                    id="toolbar-question-image"
                    title="Agregar imagen"
                    aria-label="Agregar imagen"
                    disabled>
                ▧
            </button>

            <button type="button"
                    title="Duplicar pregunta"
                    aria-label="Duplicar pregunta"
                    disabled>
                ▣
            </button>

            <span></span>

            <button type="button"
                    title="Mover hacia arriba"
                    aria-label="Mover hacia arriba"
                    disabled>
                ↑
            </button>

            <button type="button"
                    title="Mover hacia abajo"
                    aria-label="Mover hacia abajo"
                    disabled>
                ↓
            </button>

        </aside>

    </main>

</body>
</html>
