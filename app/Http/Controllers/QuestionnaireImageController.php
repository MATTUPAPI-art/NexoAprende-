<?php

namespace App\Http\Controllers;

use App\Models\Questionnaire;
use App\Models\QuestionnaireQuestion;
use App\Services\QuestionnaireImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class QuestionnaireImageController extends Controller
{
    public function __construct(
        private QuestionnaireImageService $images
    ) {}

    /**
     * Subir o reemplazar la imagen de una pregunta.
     */
    public function store(
        Request $request,
        int $questionnaire,
        int $question
    ): JsonResponse {
        $parent = $this->ownedQuestionnaire($request, $questionnaire);
        $question = $this->ownedQuestion($parent, $question);

        $request->validate([
            'image' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ]);

        $newPath = null;

        try {
            $previousPath = DB::transaction(
                function () use ($parent, $question, $request, &$newPath) {
                    $parent->lockForMutation()->assertContentEditable();
                    $lockedQuestion = QuestionnaireQuestion::query()
                        ->lockForUpdate()
                        ->findOrFail($question->id);

                    $previousPath = $lockedQuestion->image_path;
                    $newPath = $this->images->store($request->file('image'));

                    $lockedQuestion->update([
                        'image_path' => $newPath,
                    ]);

                    return $previousPath;
                }
            );
        } catch (Throwable $exception) {
            $this->images->delete($newPath);

            throw $exception;
        }

        $this->images->delete($previousPath);

        return response()->json([
            'message' => 'Imagen guardada correctamente.',
            'image_url' => route(
                'professional.questionnaires.questions.image.show',
                [$questionnaire, $question->id]
            ),
        ], 201);
    }

    /**
     * Mostrar una imagen únicamente al profesional propietario.
     */
    public function show(
        Request $request,
        int $questionnaire,
        int $question
    ): StreamedResponse {
        $parent = $this->ownedQuestionnaire($request, $questionnaire);
        $question = $this->ownedQuestion($parent, $question);

        abort_unless(
            $question->hasImage(),
            404
        );

        abort_unless(
            Storage::disk('local')->exists(
                $question->image_path
            ),
            404
        );

        return Storage::disk('local')->response(
            $question->image_path,
            'question-image.webp',
            [
                'Content-Type' => 'image/webp',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    /**
     * Retirar la imagen de una pregunta.
     */
    public function destroy(
        Request $request,
        int $questionnaire,
        int $question
    ): JsonResponse {
        $parent = $this->ownedQuestionnaire($request, $questionnaire);
        $question = $this->ownedQuestion($parent, $question);

        $previousPath = DB::transaction(
            function () use ($parent, $question) {
                $parent->lockForMutation()->assertContentEditable();
                $lockedQuestion = QuestionnaireQuestion::query()
                    ->lockForUpdate()
                    ->findOrFail($question->id);

                $previousPath = $lockedQuestion->image_path;

                $lockedQuestion->update([
                    'image_path' => null,
                ]);

                return $previousPath;
            }
        );

        $this->images->delete($previousPath);

        return response()->json([
            'message' => 'Imagen eliminada correctamente.',
            'image_url' => null,
        ]);
    }

    /**
     * Verificar la propiedad del cuestionario y la pregunta.
     */
    private function ownedQuestion(
        Questionnaire $ownedQuestionnaire,
        int $question
    ): QuestionnaireQuestion {
        return $ownedQuestionnaire->questions()->findOrFail($question);
    }

    private function ownedQuestionnaire(Request $request, int $questionnaire): Questionnaire
    {
        abort_unless(
            $request->user()->isProfessional(),
            403
        );

        $professional = $request->user()
            ->professionalProfile()
            ->firstOrFail();

        return $professional
            ->questionnaires()
            ->findOrFail($questionnaire);
    }
}
