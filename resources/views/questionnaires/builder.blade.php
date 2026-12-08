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
    <style>
        [data-color-mode=dark] {
            --background: #111c19;
            --surface: #1a2b25;
            --text: #e8f0ec;
            --muted: #9ab5aa;
            --border: #263d34;
            --primary: #2a9d84;
            --primary-dark: #1e7a66;
            --primary-soft: #132d26;
        }
        .btn-theme-builder {
            padding: 6px 10px; border-radius: 8px; border: 1px solid var(--border);
            background: transparent; color: var(--muted); font: inherit; font-size: .78rem;
            cursor: pointer; transition: all .15s;
        }
        .btn-theme-builder:hover { background: var(--primary-soft); color: var(--primary); border-color: var(--primary); }
    </style>
    <script>(function(){var m=localStorage.getItem('lumina.colorMode')||'system';document.documentElement.dataset.colorMode=m==='night'?'dark':m==='day'?'light':window.matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light';})();</script>
</head>

<body>

    <header class="builder-header">

        <div class="header-brand">

            <a class="brand-icon"
               href="{{ route('professional.questionnaires.index') }}"
               aria-label="Volver a cuestionarios">
                L
            </a>

            <a class="btn btn-secondary" href="{{ route('professional.questionnaires.preview', $questionnaire) }}"
               target="_blank" rel="noopener" title="Abre el borrador guardado en otra pestaña">Vista previa</a>
            @if ($versioningAvailable)
                <a class="btn btn-secondary" href="{{ route('professional.questionnaires.versions.index', $questionnaire) }}">Historial</a>
                <button class="btn btn-primary" type="button" id="publish-questionnaire" @if ($contentLocked) hidden @endif disabled>Publicar</button>
                <button class="btn btn-secondary" type="button" id="archive-questionnaire"
                        @if (!$latestPublication || $questionnaire->archived_at) hidden @endif disabled>Archivar publicación</button>
            @endif

            <div>
                <strong>Lúmina</strong>
                <span>Editor de cuestionarios</span>
            </div>

        </div>

        <div class="header-actions">

            <button type="button" id="builder-theme-btn" class="btn-theme-builder" aria-label="Cambiar tema de color">◑</button>

            <span class="save-status" role="status">
                {{ $contentLocked ? 'Contenido bloqueado por asignaciones' : 'Preparando editor…' }}
            </span>

            <a class="btn btn-secondary"
               href="{{ route(
                   'professional.questionnaires.edit',
                   $questionnaire
               ) }}">
                Gestionar asignaciones
            </a>

        </div>

    </header>

    <nav class="builder-tabs"
         role="tablist" aria-label="Secciones del editor">

        <button type="button" class="tab active" id="questions-tab" role="tab"
                aria-controls="questions-panel" aria-selected="true">
            Preguntas
        </button>

        <button type="button" class="tab" id="answers-tab" role="tab"
                aria-controls="answers-panel" aria-selected="false" tabindex="-1" disabled>
            Respuestas
        </button>

        <button type="button" class="tab" id="settings-tab" role="tab"
                aria-controls="settings-panel" aria-selected="false" tabindex="-1" disabled>
            Configuración
        </button>

    </nav>

    <main class="builder-workspace"
          id="questionnaire-builder"
          data-content-locked="{{ $contentLocked ? 'true' : 'false' }}"
          data-metadata-url="{{ route('professional.questionnaires.update', $questionnaire) }}"
          data-metadata-revision="{{ $questionnaire->metadataRevision() }}"
          data-structure-revision="{{ $questionnaire->editorStructure()['revision'] }}"
          @if ($versioningAvailable)
          data-publication-revision="{{ $publicationRevision }}"
          data-publication-url="{{ route('professional.questionnaires.versions.store', $questionnaire) }}"
          data-archive-url="{{ route('professional.questionnaires.archive', $questionnaire) }}"
          data-published="{{ $latestPublication ? 'true' : 'false' }}"
          data-archived="{{ $questionnaire->archived_at ? 'true' : 'false' }}"
          data-draft-differs="{{ $draftDiffers ? 'true' : 'false' }}"
          @endif
          data-reorder-url="{{ route('professional.questionnaires.questions.reorder', $questionnaire) }}"
          data-duplicate-url="{{ route('professional.questionnaires.questions.duplicate', [$questionnaire, '__question__']) }}"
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
            <section class="builder-card publication-summary" aria-label="Estado de publicación">
                <p id="publication-state">
                    @if ($latestPublication)
                        {{ $questionnaire->archived_at ? 'Publicación archivada' : 'Publicación vigente' }}
                        · Versión {{ $latestPublication->number }} · {{ $latestPublication->published_at->utc()->format('d/m/Y H:i') }} UTC
                    @else
                        Borrador
                    @endif
                </p>
                <p id="published-audience" @unless ($latestPublication) hidden @endunless>
                    @if ($latestPublication)
                        Audiencia publicada · {{ $latestPublication->audience === 'assigned' ? 'Personalizada o asignada' : 'Privada' }}
                    @endif
                </p>
                <p id="publication-draft" @if ($latestPublication && !$draftDiffers) hidden @endif>Borrador pendiente de publicar.</p>
                @unless($versioningAvailable)
                    <p>La publicación se habilitará cuando esté disponible el esquema de versiones.</p>
                @endunless
                <p id="publication-message" role="status" hidden></p>
                <a id="publication-current" class="btn btn-secondary" href="{{ route('professional.questionnaires.builder', $questionnaire) }}"
                   target="_blank" rel="noopener" hidden>Abrir versión vigente en otra pestaña</a>
            </section>
            @if ($contentLocked)
                <p class="builder-card">
                    Puedes consultar este cuestionario. Para editarlo, primero deben retirarse las asignaciones pendientes que corresponda.
                </p>
            @endif

            <div class="metadata-feedback" id="metadata-feedback" hidden>
                <p id="metadata-error" role="alert"></p>
                <button type="button" class="btn btn-secondary" id="metadata-retry" hidden>Reintentar datos generales</button>
                <a class="btn btn-secondary" id="metadata-recovery" href="{{ route('professional.questionnaires.builder', $questionnaire) }}"
                   target="_blank" rel="noopener" hidden>Abrir versión actual en otra pestaña</a>
            </div>

            <div id="questions-panel" role="tabpanel" aria-labelledby="questions-tab">
            <div class="structure-feedback" id="structure-feedback" hidden>
                <p id="structure-message" role="status"></p>
                <a class="btn btn-secondary" id="structure-recovery" href="{{ route('professional.questionnaires.builder', $questionnaire) }}"
                   target="_blank" rel="noopener" hidden>Abrir versión actual en otra pestaña</a>
            </div>
            <section class="builder-card title-card" aria-labelledby="builder-header-label">

                <span class="section-label" id="builder-header-label">
                    INFORMACIÓN GENERAL
                </span>

                <label class="metadata-label" for="builder-title">
                    Título del cuestionario
                </label>

                <input
                    id="builder-title"
                    data-metadata-field="title"
                    class="questionnaire-title"
                    type="text"
                    maxlength="{{ $questionnaire::TITLE_LIMIT }}"
                    value="{{ $questionnaire->title }}"
                    readonly
                    required
                >

                <label class="metadata-label" for="builder-description">
                    Descripción
                </label>

                <textarea
                    id="builder-description"
                    data-metadata-field="description"
                    class="questionnaire-description"
                    placeholder="Descripción del cuestionario"
                    maxlength="{{ $questionnaire::DESCRIPTION_LIMIT }}"
                    readonly
                >{{ $questionnaire->description }}</textarea>

                <label class="metadata-label" for="builder-instructions">
                    Instrucciones para el estudiante
                </label>

                <textarea
                    id="builder-instructions"
                    data-metadata-field="instructions"
                    class="questionnaire-description"
                    placeholder="Instrucciones para responder"
                    maxlength="{{ $questionnaire::INSTRUCTIONS_LIMIT }}"
                    readonly
                >{{ $questionnaire->instructions }}</textarea>

                <div class="title-footer">

                    <span class="visibility-status" id="metadata-visibility">
                        {{ $questionnaire->isPublic() ? 'Público previsto' : $questionnaire->visibilityLabel() }}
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

                        <div class="drag-handle" aria-hidden="true"
                             title="Arrastra para reordenar">
                            ⠿ Arrastrar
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
                                    data-structure-action="duplicate"
                                    type="button"
                                    title="Duplicar pregunta"
                                    disabled>
                                Duplicar
                            </button>

                            <button class="icon-button"
                                    data-structure-action="delete"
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
            <div id="answers-panel" role="tabpanel" aria-labelledby="answers-tab" hidden></div>
            <section id="settings-panel" role="tabpanel" aria-labelledby="settings-tab" class="builder-card settings-card" hidden>
                <h2>Configuración</h2>
                <h3>Publicación</h3>
                <p>El borrador es editable. Cada publicación conserva una versión independiente. Archivar impide nuevas asignaciones y conserva el historial.</p>

                <h3>Audiencia prevista</h3>
                <label for="builder-audience">Quién podrá acceder a la próxima versión</label>
                <select id="builder-audience" class="builder-select" data-metadata-field="visibility"
                        aria-describedby="audience-help" disabled>
                    <option value="private" @selected($questionnaire->isPrivate())>Privada</option>
                    <option value="assigned" @selected($questionnaire->isAssigned())>Personalizada o asignada</option>
                    <option value="public" @selected($questionnaire->isPublic()) disabled>Pública para usuarios autenticados (pendiente)</option>
                </select>
                <p class="builder-help" id="audience-help">La audiencia del borrador se fija al publicar. La audiencia pública autenticada sigue restringida.</p>

                <h3>Disponibilidad para asignar</h3>
                <label class="metadata-checkbox" for="builder-active">
                    <input id="builder-active" type="checkbox" data-metadata-field="is_active"
                           aria-describedby="active-help" @checked($questionnaire->is_active) disabled>
                    Permitir nuevas asignaciones
                </label>
                <p class="builder-help" id="active-help">Esta opción controla las nuevas asignaciones a perfiles autorizados. El cuestionario sigue siendo privado para visitantes.</p>
            </section>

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
                    id="toolbar-duplicate-question"
                    title="Duplicar pregunta"
                    aria-label="Duplicar pregunta"
                    disabled>
                ▣
            </button>

            <span></span>

            <button type="button"
                    id="toolbar-move-up"
                    title="Mover hacia arriba"
                    aria-label="Mover hacia arriba"
                    disabled>
                ↑
            </button>

            <button type="button"
                    id="toolbar-move-down"
                    title="Mover hacia abajo"
                    aria-label="Mover hacia abajo"
                    disabled>
                ↓
            </button>

        </aside>

    </main>
    <script>
        (function(){
            var KEY='lumina.colorMode',M=['system','day','night'],L={system:'◑ Auto',day:'☀ Claro',night:'☾ Oscuro'};
            function ap(m){document.documentElement.dataset.colorMode=m==='night'?'dark':m==='day'?'light':window.matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light';}
            var s=localStorage.getItem(KEY)||'system';
            var b=document.getElementById('builder-theme-btn');
            if(b){b.textContent=L[s];b.addEventListener('click',function(){var i=(M.indexOf(s)+1)%M.length;s=M[i];localStorage.setItem(KEY,s);ap(s);b.textContent=L[s];});}
        })();
    </script>
</body>
</html>
