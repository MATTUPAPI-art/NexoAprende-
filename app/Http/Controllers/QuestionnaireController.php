<?php

namespace App\Http\Controllers;

use App\Models\ProfessionalProfile;
use App\Models\Questionnaire;
use App\Services\QuestionnairePublishing;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Services\QuestionnaireImageService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class QuestionnaireController extends Controller
{
    /**
     * Mostrar los cuestionarios del profesional.
     */
    public function index(Request $request): View
    {
        $professional = $this->professional($request);

        $questionnaires = $professional
            ->questionnaires()
            ->withCount('questions')
            ->withExists('assignments')
            ->when(Questionnaire::versioningAvailable(), fn ($query) => $query->withExists('versions')->with('currentPublication'))
            ->latest()
            ->get();

        return view('questionnaires.index', [
            'professional' => $professional,
            'questionnaires' => $questionnaires,
        ]);
    }

    /**
     * Mostrar el formulario de creación.
     */
    public function create(Request $request): View
    {
        $this->professional($request);

        return view('questionnaires.create');
    }

    /**
     * Guardar un cuestionario.
     */
    public function store(
        Request $request
    ): RedirectResponse {
        $professional = $this->professional($request);

        $validated = $request->validate([
            'title' => [
                'required',
                'string',
                'max:'.Questionnaire::TITLE_LIMIT,
            ],
            'description' => [
                'nullable',
                'string',
                'max:'.Questionnaire::DESCRIPTION_LIMIT,
            ],
            'instructions' => [
                'nullable',
                'string',
                'max:'.Questionnaire::INSTRUCTIONS_LIMIT,
            ],
        ]);

        $questionnaire = $professional
            ->questionnaires()
            ->create([
                ...$validated,
                'is_active' => $request->boolean(
                    'is_active'
                ),
            ]);

        return redirect()
            ->route(
                'professional.questionnaires.edit',
                $questionnaire
            )
            ->with(
                'success',
                'Cuestionario creado correctamente. '
                .'Ahora puedes agregar preguntas.'
            );
    }

    /**
     * Mostrar el formulario de edición.
     */
    public function edit(
    Request $request,
    int $questionnaire
): View {
    $professional = $this->professional($request);

    $eligibleProfiles = $professional->childProfiles();
    \App\Models\ProfessionalConsent::restrict($eligibleProfiles, 'allow_questionnaires');
    $authorizedChildren = $eligibleProfiles->orderBy('name')->get();

    $questionnaire = $professional
        ->questionnaires()
        ->with([
            'questions.options',
            'assignments' => function ($query) use ($authorizedChildren) {
                $query->when(\App\Models\QuestionnaireAssignment::responsesAvailable(), fn ($assignments) => $assignments->withExists('response'));
                $query->whereIn(
                    'child_profile_id',
                    $authorizedChildren->modelKeys()
                )
                ->with('childProfile')
                ->latest('assigned_at');
            },
        ])
        ->findOrFail($questionnaire);

    $assignedChildIds = $questionnaire
        ->assignments
        ->pluck('child_profile_id');

    $availableChildren = $authorizedChildren
        ->whereNotIn('id', $assignedChildIds)
        ->values();
    $versioningAvailable = Questionnaire::versioningAvailable();
    $publication = $versioningAvailable ? $questionnaire->latestPublication() : null;

    return view('questionnaires.edit', [
        'questionnaire' => $questionnaire,
        'authorizedChildren' => $authorizedChildren,
        'availableChildren' => $availableChildren,
        'contentLocked' => $questionnaire->assignments()->exists(),
        'hasVersions' => $versioningAvailable && $questionnaire->versions()->exists(),
        'publication' => $publication,
        'assignmentBlockReason' => $questionnaire->assignmentBlockReason($publication, $versioningAvailable),
    ]);
}

    /**
     * Actualizar el cuestionario.
     */
    public function update(
        Request $request,
        int $questionnaire
    ): RedirectResponse|JsonResponse {
        $professional = $this->professional($request);

        $questionnaire = $professional
            ->questionnaires()
            ->findOrFail($questionnaire);

        [$saved, $reconciled] = DB::transaction(function () use ($questionnaire, $request): array {
            $locked = $questionnaire->lockForMutation();
            $locked->assertContentEditable();

            $revision = $request->validate([
                'revision' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/D'],
            ], ['revision.required' => 'Recarga el cuestionario para confirmar su revisión antes de guardar.'])['revision'];
            $sameRevision = hash_equals($locked->metadataRevision(), $revision);
            $reconcile = $request->isJson() && $request->input('reconcile') === true;
            if ($sameRevision && $reconcile) {
                // The original snapshot did not change the server. Confirm without writing it.
                return [$locked, false];
            }
            if (!$sameRevision && !$reconcile) {
                $this->metadataConflict($request);
            }

            try {
                $validated = $request->validate([
                    'title' => ['required', 'string', 'max:'.Questionnaire::TITLE_LIMIT],
                    'description' => ['nullable', 'string', 'max:'.Questionnaire::DESCRIPTION_LIMIT],
                    'instructions' => ['nullable', 'string', 'max:'.Questionnaire::INSTRUCTIONS_LIMIT],
                    'visibility' => ['sometimes', 'required', Rule::in([
                        Questionnaire::VISIBILITY_PRIVATE,
                        Questionnaire::VISIBILITY_ASSIGNED,
                        Questionnaire::VISIBILITY_PUBLIC,
                    ])],
                    'is_active' => [$request->isJson() ? 'required' : 'sometimes', 'boolean'],
                ], [
                    'title.required' => 'Escribe un título para el cuestionario.',
                    'title.max' => 'El título admite hasta :max caracteres.',
                    'description.max' => 'La descripción admite hasta :max caracteres.',
                    'instructions.max' => 'Las instrucciones admiten hasta :max caracteres.',
                    'visibility.in' => 'Selecciona una audiencia disponible. La publicación se habilitará en otra fase.',
                    'is_active.boolean' => 'Elige si se permiten nuevas asignaciones.',
                ]);
            } catch (ValidationException $exception) {
                if ($reconcile) {
                    $this->metadataConflict($request);
                }
                throw $exception;
            }

            $current = $locked->editorMetadata();
            $next = array_replace($current, $validated, [
                'is_active' => $request->boolean('is_active'),
            ]);

            if ($reconcile) {
                if ($current === $next) {
                    return [$locked, true];
                }
                $this->metadataConflict($request);
            }

            if ($next['visibility'] === Questionnaire::VISIBILITY_PUBLIC && !$locked->isPublic()) {
                throw ValidationException::withMessages([
                    'visibility' => 'La audiencia pública se habilitará cuando esté disponible la publicación.',
                ]);
            }

            $locked->update($next);

            return [$locked, null];
        });

        if ($request->expectsJson()) {
            return response()->json([
                'metadata' => $saved->editorMetadata(),
                'revision' => $saved->metadataRevision(),
                'reconciled' => $reconciled,
            ]);
        }

        return redirect()
            ->route(
                'professional.questionnaires.edit',
                $questionnaire
            )
            ->with(
                'success',
                'Cuestionario actualizado correctamente.'
            );
    }

    private function metadataConflict(Request $request): never
    {
        $message = 'Los datos generales cambiaron en otra sesión. Abre la versión actual antes de volver a editar.';
        if ($request->expectsJson()) {
            throw new HttpResponseException(response()->json(['message' => $message], 409));
        }

        throw ValidationException::withMessages(['revision' => $message]);
    }

    /**
     * Eliminar un cuestionario propio.
     */
    public function destroy(
        Request $request,
        int $questionnaire
    ): RedirectResponse {
        $professional = $this->professional($request);

        $questionnaire = $professional
            ->questionnaires()
            ->findOrFail($questionnaire);

        DB::transaction(function () use ($questionnaire): void {
    $lockedQuestionnaire = $questionnaire->lockForMutation();
    $lockedQuestionnaire->assertContentEditable();
    if (Questionnaire::versioningAvailable() && $lockedQuestionnaire->versions()->exists()) {
        throw ValidationException::withMessages([
            'questionnaire' => 'El cuestionario tiene versiones históricas. Puedes archivar su publicación.',
        ]);
    }

    $questions = $lockedQuestionnaire
        ->questions()
        ->lockForUpdate()
        ->get();

    $paths = collect();

    foreach ($questions as $question) {
        $paths->push($question->image_path);

        $options = $question
            ->options()
            ->lockForUpdate()
            ->get();

        foreach ($options as $option) {
            $paths->push($option->image_path);
        }
    }

    $paths = $paths
        ->filter()
        ->unique()
        ->values()
        ->all();

    $lockedQuestionnaire->delete();

    DB::afterCommit(function () use ($paths): void {
        $images = app(QuestionnaireImageService::class);

        foreach ($paths as $path) {
            $images->deleteIfUnreferenced($path);
        }
    });
});

        return redirect()
            ->route('professional.questionnaires.index')
            ->with(
                'success',
                'Cuestionario eliminado correctamente.'
            );
    }

    /**
     * Obtener el perfil profesional autenticado.
     */
        /**
     * Mostrar el editor visual de cuestionarios.
     */
    public function builder(
        Request $request,
        int $questionnaire
    ): View {
        $professional = $this->professional($request);

        $questionnaire = $professional
            ->questionnaires()
            ->with('questions.options')
            ->findOrFail($questionnaire);

        $versioningAvailable = Questionnaire::versioningAvailable();
        $latest = $versioningAvailable ? $questionnaire->latestPublication() : null;
        return view('questionnaires.builder', [
            'questionnaire' => $questionnaire,
            'contentLocked' => $questionnaire->assignments()->exists(),
            'versioningAvailable' => $versioningAvailable,
            'latestPublication' => $latest,
            'publicationRevision' => $versioningAvailable ? $questionnaire->publicationRevision($latest) : null,
            'draftDiffers' => $latest && $latest->draft_revision !== app(QuestionnairePublishing::class)->fingerprint($questionnaire),
        ]);
    }
    private function professional(
        Request $request
    ): ProfessionalProfile {
        abort_unless(
            $request->user()->isProfessional(),
            403
        );

        return $request->user()
            ->professionalProfile()
            ->firstOrFail();
    }
}
