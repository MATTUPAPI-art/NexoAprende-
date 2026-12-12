@extends('questionnaires.layout')

@section('navigation')
    @include('partials.dashboard-nav')
@endsection

@section('title', 'Mis cuestionarios')

@push('styles')
    .questionnaire-grid {
        display: grid;
        grid-template-columns: repeat(
            auto-fit,
            minmax(280px, 1fr)
        );
        gap: 18px;
    }

    .questionnaire-card {
        display: flex;
        min-height: 260px;
        padding: 24px;
        justify-content: space-between;
        flex-direction: column;
    }

    .questionnaire-header {
        display: flex;
        margin-bottom: 18px;
        align-items: flex-start;
        justify-content: space-between;
        gap: 15px;
    }

    .status {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 10px;
        border: 1px solid transparent;
        border-radius: 999px;
        font-size: 0.74rem;
        font-weight: 900;
        white-space: nowrap;
    }

    .status::before {
        content: '';
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: currentColor;
    }

    .status-active {
        color: #0f5a44;
        background: #e3f4ec;
        border-color: #a9d8c2;
    }

    .status-inactive {
        color: #6b4a08;
        background: #fff5d9;
        border-color: #ecd39a;
    }
    [data-color-mode="dark"] .status-active { color: #bcebd9; background: #1f4339; border-color: #3c7564; }
    [data-color-mode="dark"] .status-inactive { color: #ffe1a0; background: #3d2c11; border-color: #6e5320; }

    .questionnaire-card h2 {
        margin-bottom: 10px;
        font-size: 1.25rem;
    }

    .questionnaire-description {
        display: -webkit-box;
        overflow: hidden;
        margin-bottom: 20px;
        color: var(--muted);
        line-height: 1.55;
        -webkit-box-orient: vertical;
        -webkit-line-clamp: 3;
    }

    .questionnaire-metrics {
        display: flex;
        margin-bottom: 20px;
        gap: 10px;
        flex-wrap: wrap;
    }

    .metric {
        padding: 8px 10px;
        border-radius: 10px;
        color: var(--primary-dark);
        background: var(--primary-soft);
        font-size: 0.8rem;
        font-weight: 800;
    }

    .card-actions {
        display: grid;
        grid-template-columns: 1fr auto;
        gap: 10px;
    }

    .delete-form {
        margin: 0;
    }

    .delete-form .button {
        width: 100%;
    }
@endpush

@section('content')
    @if (\App\Models\ProfessionalTemplate::available() && auth()->user()->professionalProfile?->verified)
        <p><a class="button button-secondary" href="{{ route('professional.templates.index') }}">Catálogo profesional de plantillas</a></p>
    @endif
    <header class="page-header">
        <div>
            <p class="eyebrow">Herramientas profesionales</p>

            <h1>Mis cuestionarios</h1>

            <p class="page-description">
                Crea instrumentos personalizados para recopilar
                información educativa y realizar un seguimiento
                descriptivo de los perfiles autorizados.
            </p>
        </div>

        <a
            class="button button-primary"
            href="{{ route(
                'professional.questionnaires.create'
            ) }}"
        >
            + Crear cuestionario
        </a>
    </header>

    @error('questionnaire')
        <p class="error-message" role="alert">{{ $message }}</p>
    @enderror

    @if ($questionnaires->isEmpty())
        <section class="card empty-state">
            <div class="empty-icon" aria-hidden="true">
                ?
            </div>

            <h2>Todavía no tienes cuestionarios</h2>

            <p>
                Comienza creando un cuestionario y después agrega
                preguntas escritas, de opción única o de selección
                múltiple.
            </p>

            <a
                class="button button-primary"
                href="{{ route(
                    'professional.questionnaires.create'
                ) }}"
            >
                Crear primer cuestionario
            </a>
        </section>
    @else
        <section
            class="questionnaire-grid"
            aria-label="Cuestionarios creados"
        >
            @foreach ($questionnaires as $questionnaire)
                <article class="card questionnaire-card">
                    <div>
                        <div class="questionnaire-header">
                            <h2>{{ $questionnaire->title }}</h2>

                            @php
                                $versioning = $questionnaire->relationLoaded('currentPublication');
                                $publication = $versioning ? $questionnaire->currentPublication : null;
                                $reason = $questionnaire->assignmentBlockReason($publication, $versioning);
                                $state = match (true) {
                                    $questionnaire->archived_at !== null => 'Archivado',
                                    $versioning && !$publication => 'Borrador',
                                    $reason === null => 'Asignable',
                                    !$questionnaire->is_active => 'Asignaciones pausadas',
                                    default => 'Publicado sin asignación',
                                };
                            @endphp
                            <span class="status {{ $reason === null ? 'status-active' : 'status-inactive' }}">{{ $state }}</span>
                        </div>
                        @if ($reason)<p>{{ $reason }}</p>@endif

                        <p class="questionnaire-description">
                            {{ $questionnaire->description
                                ?: 'Sin descripción registrada.' }}
                        </p>

                        <div class="questionnaire-metrics">
                            <span class="metric">
                                {{ $questionnaire->questions_count }}
                                {{ $questionnaire->questions_count === 1
                                    ? 'pregunta'
                                    : 'preguntas' }}
                            </span>

                            <span class="metric">
                                Creado el
                                {{ $questionnaire->created_at
                                    ->format('d/m/Y') }}
                            </span>
                        </div>
                    </div>

                    <div class="card-actions">
                        <a
    class="button button-primary"
    style="grid-column: 1 / -1;"
    href="{{ route(
        'professional.questionnaires.builder',
        $questionnaire
    ) }}"
>
    Abrir editor visual
</a>
                        <a class="button button-secondary" href="{{ route('professional.questionnaires.responses.index', $questionnaire) }}">Ver respuestas</a>
                        <a
                            class="button button-secondary"
                            href="{{ route(
                                'professional.questionnaires.edit',
                                $questionnaire
                            ) }}"
                        >
                            Configuración y asignaciones
                        </a>

                        @if ($questionnaire->versions_exists ?? false)
                            <a class="button button-secondary" href="{{ route('professional.questionnaires.versions.index', $questionnaire) }}">Historial de versiones</a>
                        @else
                        <form
                            class="delete-form"
                            method="POST"
                            action="{{ route(
                                'professional.questionnaires.destroy',
                                $questionnaire
                            ) }}"
                            onsubmit="
                                return confirm(
                                    '¿Eliminar este cuestionario?'
                                );
                            "
                        >
                            @csrf
                            @method('DELETE')

                            <button
                                class="button button-danger"
                                type="submit"
                                aria-label="Eliminar cuestionario"
                                @disabled($questionnaire->assignments_exists)
                            >
                                {{ $questionnaire->assignments_exists ? 'Tiene asignaciones' : 'Eliminar' }}
                            </button>
                        </form>
                        @endif
                    </div>
                </article>
            @endforeach
        </section>
    @endif
@endsection
