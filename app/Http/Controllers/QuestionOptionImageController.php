<?php

namespace App\Http\Controllers;

use App\Models\QuestionOption;
use App\Models\Questionnaire;
use App\Services\QuestionnaireImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class QuestionOptionImageController extends Controller
{
    public function __construct(
        private QuestionnaireImageService $images
    ) {}

    /**
     * Subir o reemplazar la imagen de una opción.
     */
    public function store(
        Request $request,
        int $questionnaire,
        int $question,
        int $option
    ): JsonResponse {
        $parent = $this->ownedQuestionnaire($request, $questionnaire);
        $ownedOption = $this->ownedOption($parent, $question, $option);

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
                function () use ($parent, $ownedOption, $request, &$newPath) {
                    $parent->lockForMutation()->assertContentEditable();
                    $lockedOption = QuestionOption::query()
                        ->lockForUpdate()
                        ->findOrFail($ownedOption->id);

                    $previousPath = $lockedOption->image_path;
                    $newPath = $this->images->store($request->file('image'));

                    $lockedOption->update([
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
            'message' => 'Imagen de opción guardada correctamente.',
            'option_id' => $ownedOption->id,
            'image_url' => route(
                'professional.questionnaires.questions.options.image.show',
                [
                    $questionnaire,
                    $question,
                    $option,
                ]
            ),
        ], 201);
    }

    /**
     * Mostrar la imagen de una opción propia.
     */
    public function show(
        Request $request,
        int $questionnaire,
        int $question,
        int $option
    ): StreamedResponse {
        $parent = $this->ownedQuestionnaire($request, $questionnaire);
        $ownedOption = $this->ownedOption($parent, $question, $option);

        abort_unless(
            $ownedOption->hasImage(),
            404
        );

        abort_unless(
            Storage::disk('local')->exists(
                $ownedOption->image_path
            ),
            404
        );

        return Storage::disk('local')->response(
            $ownedOption->image_path,
            'option-image.webp',
            [
                'Content-Type' => 'image/webp',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    /**
     * Retirar la imagen sin eliminar la opción.
     */
    public function destroy(
        Request $request,
        int $questionnaire,
        int $question,
        int $option
    ): JsonResponse {
        $parent = $this->ownedQuestionnaire($request, $questionnaire);
        $ownedOption = $this->ownedOption($parent, $question, $option);

        $previousPath = DB::transaction(
            function () use ($parent, $ownedOption) {
                $parent->lockForMutation()->assertContentEditable();
                $lockedOption = QuestionOption::query()
                    ->lockForUpdate()
                    ->findOrFail($ownedOption->id);

                $previousPath = $lockedOption->image_path;

                $lockedOption->update([
                    'image_path' => null,
                ]);

                return $previousPath;
            }
        );

        $this->images->delete($previousPath);

        return response()->json([
            'message' => 'Imagen de opción eliminada correctamente.',
            'option_id' => $ownedOption->id,
            'image_url' => null,
        ]);
    }

    /**
     * Verificar toda la cadena de propiedad.
     */
    private function ownedOption(
        Questionnaire $ownedQuestionnaire,
        int $question,
        int $option
    ): QuestionOption {
        $ownedQuestion = $ownedQuestionnaire->questions()->findOrFail($question);
        return $ownedQuestion->options()->findOrFail($option);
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
