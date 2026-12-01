<?php

namespace App\Http\Controllers;

use App\Models\ProfessionalProfile;
use App\Models\Questionnaire;
use App\Models\QuestionnaireQuestion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Services\QuestionnaireImageService;
use Throwable;

class QuestionnaireQuestionController extends Controller
{
    /**
     * Agregar una pregunta al cuestionario.
     */
    public function store(
    Request $request,
    int $questionnaire
): RedirectResponse|JsonResponse {
    $questionnaire = $this->ownedQuestionnaire(
        $request,
        $questionnaire
    );

    $validated = $this->validateQuestion($request);

    [$question, $structure] = DB::transaction(function () use (
        $questionnaire,
        $validated,
        $request
    ): array {
        $questionnaire = $questionnaire->lockForMutation();
        $questionnaire->assertContentEditable();

        $current = $this->validateStructure($request, $questionnaire, required: false);
        $this->assertRoomForQuestion($current['ids']);
        $this->writeOrder($questionnaire, $current['ids']);
        $nextPosition = count($current['ids']) + 1;

        $question = $questionnaire
            ->questions()
            ->create([
                'question_text' =>
                    $validated['question_text'],
                'question_type' =>
                    $validated['question_type'],
                'is_required' =>
                    $validated['is_required'],
                'position' => $nextPosition,
                'settings' => $validated['settings'],
            ]);

        $this->replaceOptions(
            $question,
            $validated['options']
        );

        return [$question->load('options'), $questionnaire->editorStructure()];
    });

    if ($request->expectsJson()) {
        return response()->json([
            'message' => 'Pregunta agregada correctamente.',
            'question' => $question,
            'revision' => $question->editorRevision(),
            'media' => $this->editorMedia($question),
            'structure' => $structure,
        ], 201);
    }

    return redirect()
        ->route(
            'professional.questionnaires.edit',
            $questionnaire
        )
        ->with(
            'success',
            'Pregunta agregada correctamente.'
        );
}

    /**
     * Actualizar una pregunta propia.
     */
    public function update(
    Request $request,
    int $questionnaire,
    int $question
): RedirectResponse|JsonResponse {
    $questionnaire = $this->ownedQuestionnaire(
        $request,
        $questionnaire
    );

    $savedQuestion = DB::transaction(function () use ($questionnaire, $question, $request): QuestionnaireQuestion {
        $parent = $questionnaire->lockForMutation();
        $question = $parent->questions()->with('options')->findOrFail($question);
        $parent->assertContentEditable();

        $revision = $this->validateRevision($request);

        $validated = $this->validateQuestion($request);
        if ($question->options->isNotEmpty() && $validated['options'] !== [] &&
            array_keys($request->input('option_ids') ?? []) !== array_keys($request->input('options') ?? [])) {
            throw ValidationException::withMessages([
                'option_ids' => 'Envía los identificadores de las opciones desde el editor visual.',
            ]);
        }

        $attributes = [
            'question_text' => $validated['question_text'],
            'question_type' => $validated['question_type'],
            'is_required' => $validated['is_required'],
            'settings' => $validated['settings'],
        ];

        if (!hash_equals($question->editorRevision(), $revision)) {
            // Only an explicit retry may acknowledge an already applied save.
            // A fresh request must not adopt the revision of another tab's changes.
            if ($request->isJson() && $request->input('reconcile') === true &&
                $this->matchesEditorContent($question, $attributes, $validated['options'])) {
                return $question;
            }

            $this->revisionConflict($request);
        }

        $question->update($attributes);
        $this->replaceOptions(
            $question,
            $validated['options']
        );

        return $question->load('options');
    });

    if ($request->expectsJson()) {
        return response()->json([
            'message' => 'Pregunta actualizada correctamente.',
            'question' => $savedQuestion,
            'revision' => $savedQuestion->editorRevision(),
            'media' => $this->editorMedia($savedQuestion),
        ]);
    }

    return redirect()
        ->route(
            'professional.questionnaires.edit',
            $questionnaire
        )
        ->with(
            'success',
            'Pregunta actualizada correctamente.'
        );
}

    /**
     * Eliminar una pregunta propia.
     */
    public function destroy(
    Request $request,
    int $questionnaire,
    int $question
): RedirectResponse|JsonResponse {
    $questionnaire = $this->ownedQuestionnaire(
        $request,
        $questionnaire
    );

    $structure = DB::transaction(function () use ($questionnaire, $question, $request): array {
        $parent = $questionnaire->lockForMutation();
        $lockedQuestion = $parent->questions()->with('options')->findOrFail($question);
        $parent->assertContentEditable();
        $current = $this->validateStructure($request, $parent, required: false);
        if (!hash_equals($lockedQuestion->editorRevision(), $this->validateRevision($request))) {
            $this->revisionConflict($request);
        }

        $paths = $lockedQuestion->options->pluck('image_path')
            ->push($lockedQuestion->image_path)->filter()->unique()->all();

        $lockedQuestion->delete();
        $this->writeOrder($parent, array_values(array_diff($current['ids'], [$question])));

        DB::afterCommit(function () use ($paths): void {
            $images = app(QuestionnaireImageService::class);
            foreach ($paths as $path) {
                $images->deleteIfUnreferenced($path);
            }
        });

        return $parent->editorStructure();
    });

    if ($request->expectsJson()) {
        return response()->json([
            'message' => 'Pregunta eliminada correctamente.',
            'question_id' => $question,
            'structure' => $structure,
        ]);
    }

    return redirect()
        ->route(
            'professional.questionnaires.edit',
            $questionnaire
        )
        ->with(
            'success',
            'Pregunta eliminada correctamente.'
        );
}

    public function duplicate(Request $request, int $questionnaire, int $question, QuestionnaireImageService $images): JsonResponse
    {
        $owned = $this->ownedQuestionnaire($request, $questionnaire);
        $paths = [];
        $copyImage = static function (?string $path) use ($images, &$paths): ?string {
            $copy = $images->copyIndependent($path);
            if ($copy !== null) {
                $paths[] = $copy;
            }

            return $copy;
        };

        try {
            [$copy, $structure] = DB::transaction(function () use ($owned, $question, $request, $copyImage): array {
                $parent = $owned->lockForMutation();
                $parent->assertContentEditable();
                $source = $parent->questions()->with('options')->findOrFail($question);
                $current = $this->validateStructure($request, $parent);
                if (!hash_equals($source->editorRevision(), $this->validateRevision($request))) {
                    $this->revisionConflict($request);
                }
                $this->assertRoomForQuestion($current['ids']);

                $copy = $parent->questions()->create([
                    ...$source->only(['question_text', 'question_type', 'is_required', 'settings', 'position']),
                    'image_path' => $copyImage($source->image_path),
                ]);
                foreach ($source->options as $option) {
                    $copy->options()->create([
                        ...$option->only(['option_text', 'position']),
                        'image_path' => $copyImage($option->image_path),
                    ]);
                }

                $order = $current['ids'];
                array_splice($order, array_search($question, $order, true) + 1, 0, [$copy->id]);
                $this->writeOrder($parent, $order);

                return [$copy->refresh()->load('options'), $parent->editorStructure()];
            });
        } catch (Throwable $exception) {
            foreach ($paths as $path) {
                $images->deleteIfUnreferenced($path);
            }
            throw $exception;
        }

        return response()->json([
            'message' => 'Pregunta duplicada correctamente.',
            'question' => $copy,
            'revision' => $copy->editorRevision(),
            'media' => $this->editorMedia($copy),
            'structure' => $structure,
        ], 201);
    }

    public function reorder(Request $request, int $questionnaire): JsonResponse
    {
        $owned = $this->ownedQuestionnaire($request, $questionnaire);

        $structure = DB::transaction(function () use ($owned, $request): array {
            $parent = $owned->lockForMutation();
            $parent->assertContentEditable();
            $current = $this->validateStructure($request, $parent);
            $validated = $request->validate([
                'ids' => ['present', 'array', 'list', 'max:'.Questionnaire::QUESTION_POSITION_LIMIT],
                'ids.*' => ['required', 'integer', 'min:1', 'distinct'],
            ], [
                'ids.list' => 'Envía una lista ordenada de preguntas.',
                'ids.*.distinct' => 'El orden no puede incluir preguntas repetidas.',
            ]);
            $ids = array_map('intval', $validated['ids']);
            $expected = $current['ids'];
            $supplied = $ids;
            sort($expected, SORT_NUMERIC);
            sort($supplied, SORT_NUMERIC);
            if ($supplied !== $expected) {
                throw ValidationException::withMessages([
                    'ids' => 'El orden debe incluir exactamente las preguntas de este cuestionario.',
                ]);
            }

            $this->writeOrder($parent, $ids);

            return $parent->editorStructure();
        });

        return response()->json(['message' => 'Orden guardado.', 'structure' => $structure]);
    }

    private function validateStructure(Request $request, Questionnaire $parent, bool $required = true): array
    {
        $validated = $request->validate([
            'structure_revision' => [...($required ? [] : ['sometimes']), 'required', 'string', 'regex:/^[a-f0-9]{64}$/D'],
        ], ['structure_revision.required' => 'Abre la versión actual del editor para confirmar el orden.']);
        $structure = $parent->editorStructure();

        if (isset($validated['structure_revision']) &&
            !hash_equals($structure['revision'], $validated['structure_revision'])) {
            $message = 'La composición o el orden del cuestionario cambió en otra sesión. Revisa la versión actual.';
            if ($request->expectsJson()) {
                throw new HttpResponseException(response()->json(['message' => $message], 409));
            }
            throw ValidationException::withMessages(['structure_revision' => $message]);
        }

        return $structure;
    }

    private function writeOrder(Questionnaire $parent, array $ids): void
    {
        $positions = $parent->questions()->pluck('position', 'id');
        foreach ($ids as $index => $id) {
            $position = $index + 1;
            if ((int) $positions[$id] !== $position) {
                $parent->questions()->whereKey($id)->update(['position' => $position]);
            }
        }
    }

    private function assertRoomForQuestion(array $ids): void
    {
        if (count($ids) >= Questionnaire::QUESTION_POSITION_LIMIT) {
            throw ValidationException::withMessages(['questionnaire_size' => 'Se alcanzó el límite de preguntas.']);
        }
    }

    private function editorMedia(QuestionnaireQuestion $question): array
    {
        $version = static fn (?string $path): ?string => $path ? hash('sha256', $path) : null;

        return [
            'question' => $version($question->image_path),
            'options' => $question->options->mapWithKeys(fn ($option) => [
                $option->id => $version($option->image_path),
            ])->all(),
        ];
    }

    private function validateRevision(Request $request): string
    {
        return $request->validate([
            'revision' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/D'],
        ], ['revision.required' => 'Abre el editor visual y recarga la pregunta antes de cambiarla.'])['revision'];
    }

    private function revisionConflict(Request $request): never
    {
        $message = 'La pregunta cambió en otra sesión. Abre la versión actual y conserva tu borrador antes de recargar.';
        if ($request->expectsJson()) {
            throw new HttpResponseException(response()->json(['message' => $message], 409));
        }

        throw ValidationException::withMessages(['revision' => $message]);
    }

    private function matchesEditorContent(QuestionnaireQuestion $question, array $attributes, array $options): bool
    {
        if ($question->question_text !== $attributes['question_text'] ||
            $question->question_type !== $attributes['question_type'] ||
            $question->is_required !== $attributes['is_required'] ||
            $question->settings !== $attributes['settings'] ||
            $question->options->count() !== count($options)) {
            return false;
        }

        foreach ($options as $index => $requested) {
            $current = $question->options[$index];
            if ($current->option_text !== $requested['text'] ||
                ($requested['id'] !== null && $current->id !== $requested['id'])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Validar una pregunta y preparar sus opciones.
     *
     * @return array{
     *     question_text: string,
     *     question_type: string,
     *     is_required: bool,
     *     options: array<int, string>
     * }
     */
    private function validateQuestion(
    Request $request
): array {
    $validated = $request->validate([
        'question_text' => [
            'required',
            'string',
            'max:1000',
        ],
        'question_type' => [
            'required',
            'string',
            Rule::in(QuestionnaireQuestion::TYPES),
        ],
        'is_required' => [
            'nullable',
            'boolean',
        ],
        'options' => [
            'nullable',
            'array',
            'max:10',
        ],
        'options.*' => [
            'nullable',
            'string',
            'max:255',
        ],
        'option_ids' => [
    'nullable',
    'array',
    'max:10',
],
'option_ids.*' => [
    'nullable',
    'integer',
    'min:1',
    'distinct',
],
        'settings' => [
            'nullable',
            'array:min,max,min_label,max_label,stars',
        ],
        'settings.min' => [
            'nullable',
            'integer',
            'min:0',
            'max:1',
        ],
        'settings.max' => [
            'nullable',
            'integer',
            'min:2',
            'max:10',
        ],
        'settings.min_label' => [
            'nullable',
            'string',
            'max:100',
        ],
        'settings.max_label' => [
            'nullable',
            'string',
            'max:100',
        ],
        'settings.stars' => [
            'nullable',
            'integer',
            'min:3',
            'max:10',
        ],
    ]);

    $type = $validated['question_type'];

    $options = collect($validated['options'] ?? [])
    ->map(
        fn (mixed $option, $index): array => [
            'id' => isset($validated['option_ids'][$index])
                ? (int) $validated['option_ids'][$index]
                : null,

            'text' => trim((string) $option),
        ]
    )
    ->filter(
        fn (array $option): bool =>
            $option['text'] !== ''
    )
    ->values()
    ->all();

    $usesOptions = in_array(
        $type,
        [
            QuestionnaireQuestion::TYPE_SINGLE_CHOICE,
            QuestionnaireQuestion::TYPE_MULTIPLE_CHOICE,
            QuestionnaireQuestion::TYPE_DROPDOWN,
            QuestionnaireQuestion::TYPE_IMAGE_CHOICE,
        ],
        true
    );

    if ($usesOptions && count($options) < 2) {
        throw ValidationException::withMessages([
            'options' =>
                'Las preguntas de selección deben tener '
                .'al menos dos opciones.',
        ]);
    }

    $inputSettings = $validated['settings'] ?? [];

    $settings = match ($type) {
        QuestionnaireQuestion::TYPE_LINEAR_SCALE => [
            'min' => (int) ($inputSettings['min'] ?? 1),
            'max' => (int) ($inputSettings['max'] ?? 5),
            'min_label' => $inputSettings['min_label'] ?? '',
            'max_label' => $inputSettings['max_label'] ?? '',
        ],

        QuestionnaireQuestion::TYPE_RATING => [
            'stars' => (int) ($inputSettings['stars'] ?? 5),
        ],

        default => null,
    };

    return [
        'question_text' => $validated['question_text'],
        'question_type' => $type,
        'is_required' => $request->boolean('is_required'),
        'options' => $usesOptions ? $options : [],
        'settings' => $settings,
    ];
}

    /**
     * Reemplazar las opciones de una pregunta.
     *
     * @param array<int, string> $options
     */
    private function replaceOptions(
    QuestionnaireQuestion $question,
    array $options
): void {
    $existingOptions = $question
        ->options()
        ->lockForUpdate()
        ->get()
        ->keyBy('id');

    $retainedIds = [];

    foreach ($options as $index => $option) {
        $optionId = $option['id'];

        if ($optionId !== null) {
            $existingOption = $existingOptions->get($optionId);

            if (!$existingOption) {
                throw ValidationException::withMessages([
                    'option_ids' =>
                        'Una opción no pertenece a esta pregunta.',
                ]);
            }

            $existingOption->update([
                'option_text' => $option['text'],
                'position' => $index + 1,
            ]);

            $retainedIds[] = $existingOption->id;
        } else {
            $newOption = $question
                ->options()
                ->create([
                    'option_text' => $option['text'],
                    'position' => $index + 1,
                ]);

            $retainedIds[] = $newOption->id;
        }
    }

    $removedOptions = $existingOptions
        ->whereNotIn('id', $retainedIds);

    foreach ($removedOptions as $removedOption) {
        $imagePath = $removedOption->image_path;

        $removedOption->delete();

        if ($imagePath) {
            DB::afterCommit(function () use ($imagePath): void {
                app(
                    \App\Services\QuestionnaireImageService::class
                )->deleteIfUnreferenced($imagePath);
            });
        }
    }
}

    /**
     * Obtener un cuestionario perteneciente al profesional.
     */
    private function ownedQuestionnaire(
        Request $request,
        int $questionnaire
    ): Questionnaire {
        $professional = $this->professional($request);

        return $professional
            ->questionnaires()
            ->findOrFail($questionnaire);
    }

    /**
     * Obtener el perfil profesional autenticado.
     */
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
