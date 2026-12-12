@extends('questionnaires.layout')

@section('navigation')
    @include('partials.dashboard-nav')
@endsection

@section('title', 'Editar cuestionario')

@section('content')
    <section class="page-header">
        <div>
            <p class="eyebrow">Gestión de cuestionario</p>

            <h1>Editar cuestionario</h1>

            <p class="page-description">
                Consulta la información general y gestiona las asignaciones.
            </p>
        </div>

        <a
            class="button button-secondary"
            href="{{ route(
                'professional.questionnaires.index'
            ) }}"
        >
            Volver a cuestionarios
        </a>
    </section>

    @if ($errors->any())
        <div class="error-summary" role="alert">
            <strong>Revisa los datos ingresados:</strong>

            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            @error('revision')
                <a href="{{ route('professional.questionnaires.edit', $questionnaire) }}"
                   target="_blank" rel="noopener">Abrir versión actual en otra pestaña</a>
            @enderror
        </div>
    @endif

    @if ($contentLocked)
        <p id="metadata-lock" class="card form-card" role="status">
            El contenido está bloqueado mientras existan asignaciones. Puedes gestionar las asignaciones autorizadas.
        </p>
    @endif

    <form
        class="card form-card"
        method="POST"
        action="{{ route(
            'professional.questionnaires.update',
            $questionnaire
        ) }}"
    >
        @csrf
        @method('PUT')
        <input type="hidden" name="revision" value="{{ old('revision', $questionnaire->metadataRevision()) }}">

        <div class="field">
            <label for="title">
                Título del cuestionario
            </label>

            <input
                id="title"
                name="title"
                type="text"
                value="{{ old(
                    'title',
                    $questionnaire->title
                ) }}"
                maxlength="120"
                required
                @readonly($contentLocked)
                aria-invalid="{{ $errors->has('title')
                    ? 'true'
                    : 'false' }}"
            >

            @error('title')
                <p class="error-message">
                    {{ $message }}
                </p>
            @enderror
        </div>

        <div class="field">
            <label for="description">
                Descripción
            </label>

            <textarea
                id="description"
                name="description"
                maxlength="1000"
                @readonly($contentLocked)
                aria-invalid="{{ $errors->has('description')
                    ? 'true'
                    : 'false' }}"
            >{{ old(
                'description',
                $questionnaire->description
            ) }}</textarea>

            @error('description')
                <p class="error-message">
                    {{ $message }}
                </p>
            @enderror
        </div>

        <div class="field">
            <label for="instructions">
                Instrucciones
            </label>

            <textarea
                id="instructions"
                name="instructions"
                maxlength="1500"
                @readonly($contentLocked)
                aria-invalid="{{ $errors->has('instructions')
                    ? 'true'
                    : 'false' }}"
            >{{ old(
                'instructions',
                $questionnaire->instructions
            ) }}</textarea>

            @error('instructions')
                <p class="error-message">
                    {{ $message }}
                </p>
            @enderror
        </div>

        <div class="checkbox-field">
            <input
                id="is_active"
                name="is_active"
                type="checkbox"
                value="1"
                @disabled($contentLocked)
                @checked(old(
                    'is_active',
                    $questionnaire->is_active
                ))
            >

            <div>
                <label for="is_active">
                    Permitir nuevas asignaciones
                </label>

                <p class="field-help">
                    Desmarca esta opción para impedir nuevas asignaciones.
                </p>
            </div>
        </div>

        <div class="form-actions">
            <a
                class="button button-secondary"
                href="{{ route(
                    'professional.questionnaires.index'
                ) }}"
            >
                Cancelar
            </a>

            <button
                class="button button-primary"
                type="submit"
                @disabled($contentLocked)
            >
                Guardar cambios
            </button>
        </div>
    </form>

    <section class="card form-card" aria-labelledby="questions-heading">
        <h2 id="questions-heading">Preguntas del cuestionario</h2>
        <a class="button button-primary"
           href="{{ route('professional.questionnaires.builder', $questionnaire) }}">
            Abrir editor visual
        </a>

        @if ($questionnaire->questions->isNotEmpty())
            <ol>
                @foreach ($questionnaire->questions as $question)
                    <li>
                        {{ $question->question_text }}
                        @if ($question->options->isNotEmpty())
                            <ul>
                                @foreach ($question->options as $option)
                                    <li>{{ $option->option_text }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
            </ol>
        @endif
    </section>
<section class="questions-section" aria-labelledby="assignments-heading">

    <div class="section-heading">
        <div>
            <p class="eyebrow">Seguimiento educativo</p>

            <h2 id="assignments-heading">
                Asignación de cuestionarios
            </h2>

            <p class="page-description">
                Asigna este cuestionario a los perfiles infantiles
                autorizados por sus tutores.
            </p>
        </div>

        <span class="question-count">
            {{ $questionnaire->assignments->count() }}
            asignaciones
        </span>
    </div>

    <div class="card question-editor">

        <h3>Nueva asignación</h3>

        @if ($publication)
            <p>Versión {{ $publication->number }} · {{ $questionnaire->archived_at ? 'Archivada' : 'Vigente' }}
                · Audiencia {{ $publication->audience === 'assigned' ? 'asignada' : 'privada' }}</p>
        @endif
        @if ($assignmentBlockReason)
            <p role="status">{{ $assignmentBlockReason }}</p>
            @unless ($contentLocked)
                <p>En Configuración, activa las asignaciones y elige la audiencia Personalizada o asignada. Publica el borrador guardado cuando cambie su audiencia o si la publicación está archivada.</p>
                <a class="button button-secondary" href="{{ route('professional.questionnaires.builder', $questionnaire) }}#configuracion">Abrir configuración de publicación</a>
            @endunless
        @elseif ($availableChildren->isNotEmpty())

            <form
                method="POST"
                action="{{ route(
                    'professional.questionnaires.assignments.store',
                    $questionnaire
                ) }}"
            >
                @csrf
                @if ($publication)
                    <input type="hidden" name="publication_revision" value="{{ $questionnaire->publicationRevision($publication) }}">
                @endif

                <div class="field">
                    <label for="child_profile_id">
                        Seleccionar perfil infantil
                    </label>

                    <select
                        id="child_profile_id"
                        name="child_profile_id"
                        required
                        @if ($errors->has('child_profile_id')) aria-describedby="child-profile-error" @endif
                        aria-invalid="{{ $errors->has('child_profile_id')
                            ? 'true'
                            : 'false' }}"
                    >
                        <option value="">
                            Selecciona un perfil
                        </option>

                        @foreach ($availableChildren as $child)
                            <option
                                value="{{ $child->id }}"
                                @selected(
                                    old('child_profile_id') == $child->id
                                )
                            >
                                {{ $child->name }} —
                                {{ $child->age }} años
                            </option>
                        @endforeach
                    </select>

                    @error('child_profile_id')
                        <p class="error-message" id="child-profile-error">
                            {{ $message }}
                        </p>
                    @enderror

                    <p class="field-help">
                        Solo aparecen perfiles autorizados que todavía
                        no tienen asignado este cuestionario.
                    </p>
                </div>

                <div class="form-actions">
                    <button
                        class="button button-primary"
                        type="submit"
                    >
                        Asignar cuestionario
                    </button>
                </div>
            </form>

        @elseif ($authorizedChildren->isEmpty())

            <p class="field-help">
                Todavía no tienes perfiles infantiles autorizados.
                El tutor debe concederte acceso antes de realizar
                una asignación.
            </p>

        @else

            <p class="field-help">
                Todos tus perfiles autorizados ya tienen asignado
                este cuestionario.
            </p>

        @endif
    </div>

    <div class="existing-questions">

        <h3>Asignaciones registradas</h3>

        @forelse ($questionnaire->assignments as $assignment)

            <article class="card question-card">

                <div class="question-header">

                    <span class="question-position">
                        {{ $assignment->isCompleted()
                            ? 'Completado'
                            : 'Pendiente' }}
                    </span>

                    <span class="question-type">
                        {{ $assignment->assigned_at->format('d/m/Y H:i') }}
                    </span>

                </div>

                <h3>
                    {{ $assignment->childProfile->name }}
                </h3>

                <p class="field-help">
                    Edad: {{ $assignment->childProfile->age }} años
                </p>

                @if ($assignment->isCompleted())

                    <p class="field-help">
                        Completado el
                        {{ $assignment->completed_at->format('d/m/Y H:i') }}
                    </p>
                    @if ($assignment->response_exists ?? false)
                        <a class="button button-secondary" href="{{ route('professional.questionnaires.results.show', $assignment) }}">Ver respuestas</a>
                    @endif

                @else

                    <form
                        class="delete-question-form"
                        method="POST"
                        action="{{ route(
                            'professional.questionnaires.assignments.destroy',
                            [$questionnaire, $assignment]
                        ) }}"
                        onsubmit="return confirm(
                            '¿Deseas retirar esta asignación?'
                        )"
                    >
                        @csrf
                        @method('DELETE')

                        <button
                            class="button button-danger"
                            type="submit"
                        >
                            Retirar asignación
                        </button>

                    </form>

                @endif

            </article>

        @empty

            <div class="card empty-state">

                <h3>No hay asignaciones registradas</h3>

                <p>
                    Las asignaciones de este cuestionario
                    aparecerán aquí.
                </p>

            </div>

        @endforelse

    </div>

</section>
    @if ($hasVersions)
        <section class="card">
            <h2>Historial protegido</h2>
            <p>Puedes archivar su publicación desde el editor visual y conservar las versiones.</p>
            <a class="button button-secondary" href="{{ route('professional.questionnaires.versions.index', $questionnaire) }}">Historial de versiones</a>
        </section>
    @else
    <section class="card danger-zone">
        <div>
            <h2>Eliminar cuestionario</h2>

            <p>
                Esta acción eliminará también todas sus preguntas
                y opciones de forma permanente.
            </p>
        </div>

        <form
            method="POST"
            action="{{ route(
                'professional.questionnaires.destroy',
                $questionnaire
            ) }}"
            onsubmit="return confirm(
                '¿Seguro que deseas eliminar este cuestionario?'
            )"
        >
            @csrf
            @method('DELETE')

            <button
                class="button button-danger"
                type="submit"
                @disabled($contentLocked)
            >
                Eliminar cuestionario
            </button>
        </form>
    </section>
    @endif
@endsection

@push('styles')
    .error-summary {
        max-width: 820px;
        margin: 0 auto 22px;
        padding: 16px 18px;
        border: 1px solid #f2b8b5;
        border-radius: 14px;
        color: var(--danger);
        background: var(--danger-soft);
    }

    .error-summary strong {
        display: block;
        margin-bottom: 8px;
    }

    .error-summary ul {
        margin: 0;
        padding-left: 20px;
    }

    .questions-section {
        max-width: 820px;
        margin: 44px auto 0;
    }

    .section-heading {
        display: flex;
        margin-bottom: 20px;
        align-items: flex-end;
        justify-content: space-between;
        gap: 20px;
    }

    .section-heading h2 {
        margin-bottom: 8px;
    }

    .question-count {
        flex: 0 0 auto;
        padding: 8px 12px;
        border-radius: 999px;
        color: var(--primary-dark);
        background: var(--primary-soft);
        font-size: 0.82rem;
        font-weight: 900;
    }

    .question-card {
        margin-bottom: 16px;
        padding: 24px;
    }

    .question-header {
        display: flex;
        margin-bottom: 14px;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }

    .question-position,
    .question-type {
        font-size: 0.78rem;
        font-weight: 900;
        text-transform: uppercase;
    }

    .question-position {
        color: var(--primary);
    }

    .question-type {
        color: var(--muted);
    }

    .question-card h3 {
        margin-bottom: 10px;
        line-height: 1.45;
    }

    .requirement {
        margin-bottom: 16px;
        color: var(--muted);
        font-size: 0.85rem;
        font-weight: 700;
    }

    .option-list {
        margin: 0;
        padding-left: 26px;
        color: var(--text);
        line-height: 1.8;
    }

    .empty-options {
        margin: 0;
        padding: 12px 14px;
        border-radius: 10px;
        color: var(--danger);
        background: var(--danger-soft);
        font-size: 0.88rem;
        font-weight: 700;
    }

    .danger-zone {
        display: flex;
        max-width: 820px;
        margin: 34px auto 0;
        padding: 24px;
        align-items: center;
        justify-content: space-between;
        gap: 22px;
        border-color: #f2b8b5;
    }

    .danger-zone h2 {
        margin-bottom: 7px;
        color: var(--danger);
        font-size: 1.15rem;
    }

    .danger-zone p {
        margin: 0;
        color: var(--muted);
        line-height: 1.55;
    }

    @media (max-width: 700px) {
        .section-heading,
        .danger-zone {
            align-items: flex-start;
            flex-direction: column;
        }

        .danger-zone form,
        .danger-zone .button {
            width: 100%;
        }
    }
        .question-editor {
        margin-bottom: 26px;
        padding: 26px;
    }

    .question-editor h3 {
        margin-bottom: 22px;
    }

    .new-question {
        border-color: #9bcfbf;
    }

    .question-grid,
    .options-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0 18px;
    }

    select {
        width: 100%;
        min-height: 50px;
        padding: 12px 14px;
        border: 1px solid var(--border);
        border-radius: 12px;
        outline: none;
        color: var(--text);
        background: #ffffff;
        font: inherit;
    }

    select:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 4px rgba(23, 107, 91, 0.12);
    }

    .compact-checkbox {
        min-height: 50px;
        align-items: center;
    }

    .compact-checkbox input {
        flex: 0 0 auto;
        margin: 0;
    }

    .options-fieldset {
        margin: 5px 0 0;
        padding: 20px;
        border: 1px solid var(--border);
        border-radius: 14px;
        background: #f4f8f6;
    }

    .options-fieldset legend {
        padding: 0 8px;
        font-weight: 900;
    }

    .options-fieldset > .field-help {
        margin-bottom: 18px;
    }

    .options-grid .field {
        margin-bottom: 14px;
    }

    .existing-questions {
        margin-top: 24px;
    }

    .question-actions {
        display: flex;
        margin-top: 22px;
        justify-content: flex-end;
    }

    .delete-question-form {
        display: flex;
        margin-top: 14px;
        padding-top: 14px;
        justify-content: flex-end;
        border-top: 1px solid var(--border);
    }

    @media (max-width: 700px) {
        .question-grid,
        .options-grid {
            grid-template-columns: 1fr;
        }

        .question-actions,
        .delete-question-form {
            display: grid;
            grid-template-columns: 1fr;
        }

        .question-actions .button,
        .delete-question-form .button {
            width: 100%;
        }
    }
@endpush
