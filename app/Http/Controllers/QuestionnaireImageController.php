<?php

namespace App\Http\Controllers;

use App\Models\Questionnaire;
use App\Models\QuestionnaireQuestion;
use App\Services\QuestionnaireImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

        $result = $this->images->change(
            $parent, $question->id, null, $request->input('revision'), $this->images->uploadedImage($request),
        );

        return response()->json([
            'question_id' => $question->id,
            ...$result,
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
        if ($request->query->has('preview_media')) {
            $version = $request->query('preview_media');
            abort_unless(is_string($version) && hash_equals(hash('sha256', $question->image_path), $version), 409);
        }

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

        $result = $this->images->change(
            $parent, $question->id, null, $request->input('revision'), null,
        );

        return response()->json([
            'question_id' => $question->id,
            ...$result,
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
