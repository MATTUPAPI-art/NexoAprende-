<?php

namespace App\Http\Controllers;

use App\Models\Questionnaire;
use App\Models\QuestionnaireVersion;
use App\Services\QuestionnairePublishing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QuestionnairePublicationController extends Controller
{
    public function __construct(private QuestionnairePublishing $publishing) {}

    public function preview(Request $request, int $questionnaire): Response
    {
        $questionnaire = $this->owned($request, $questionnaire);
        $snapshot = DB::transaction(fn () => $this->publishing->snapshot(
            $questionnaire->lockForMutation()->load('questions.options'),
        ));
        $urls = [];
        foreach ($snapshot['content']['questions'] as $question) {
            if ($key = $question['image']) {
                $urls[$key] = route('professional.questionnaires.questions.image.show', [
                    $questionnaire, $question['id'], 'preview_media' => hash('sha256', $snapshot['paths'][$key]),
                ]);
            }
            foreach ($question['options'] as $option) {
                if ($key = $option['image']) {
                    $urls[$key] = route('professional.questionnaires.questions.options.image.show', [
                        $questionnaire, $question['id'], $option['id'], 'preview_media' => hash('sha256', $snapshot['paths'][$key]),
                    ]);
                }
            }
        }
        return $this->previewView($questionnaire, $snapshot['content'], $urls, null);
    }

    public function history(Request $request, int $questionnaire): Response
    {
        $questionnaire = $this->owned($request, $questionnaire);
        abort_unless(Questionnaire::versioningAvailable(), 404);
        return response()->view('questionnaires.history', [
            'questionnaire' => $questionnaire,
            'versions' => $questionnaire->versions()->select(['id', 'questionnaire_id', 'number', 'origin', 'audience', 'published_at', 'captured_at'])
                ->latest('number')->paginate(15),
            'latest' => $questionnaire->latestPublication(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, int $questionnaire, int $version): Response
    {
        $questionnaire = $this->owned($request, $questionnaire);
        abort_unless(Questionnaire::versioningAvailable(), 404);
        $version = $questionnaire->versions()->findOrFail($version);
        $urls = [];
        foreach (array_keys($version->image_paths) as $key) {
            $urls[$key] = route('professional.questionnaires.versions.image', [$questionnaire, $version, $key]);
        }
        return $this->previewView($questionnaire, $version->snapshot, $urls, $version);
    }

    public function image(Request $request, int $questionnaire, int $version, string $asset): StreamedResponse
    {
        $questionnaire = $this->owned($request, $questionnaire);
        abort_unless(Questionnaire::versioningAvailable(), 404);
        $version = $questionnaire->versions()->findOrFail($version);
        $path = $version->image_paths[$asset] ?? null;
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, 'imagen.webp', [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function store(Request $request, int $questionnaire): JsonResponse
    {
        $draft = $this->owned($request, $questionnaire);
        abort_unless(Questionnaire::versioningAvailable(), 409, 'El esquema de publicación aún no está disponible.');
        $digest = 'regex:/^[a-f0-9]{64}$/D';
        $validated = $request->validate([
            'lifecycle' => ['required', 'string', $digest],
            'manifest' => ['required', 'array:metadata,structure,questions'],
            'manifest.metadata' => ['required', 'string', $digest],
            'manifest.structure' => ['required', 'string', $digest],
            'manifest.questions' => ['present', 'array', 'list', 'max:'.Questionnaire::QUESTION_POSITION_LIMIT],
            'manifest.questions.*' => ['array:id,revision'],
            'manifest.questions.*.id' => ['required', 'integer', 'min:1', 'distinct'],
            'manifest.questions.*.revision' => ['required', 'string', $digest],
        ]);
        $manifest = $validated['manifest'];
        $canonical = [
            'metadata' => $manifest['metadata'],
            'structure' => $manifest['structure'],
            'questions' => array_map(fn ($question) => [
                'id' => (int) $question['id'], 'revision' => $question['revision'],
            ], $manifest['questions']),
        ];
        [$version, $created, $lifecycle] = $this->publishing->publish($draft, $request->user()->id, $canonical, $validated['lifecycle']);
        return response()->json([
            'number' => $version->number,
            'audience' => $version->audience,
            'lifecycle' => $lifecycle,
            'published_at' => $version->published_at->toISOString(),
            'url' => route('professional.questionnaires.versions.show', [$draft, $version]),
        ], $created ? 201 : 200);
    }

    public function archive(Request $request, int $questionnaire): JsonResponse
    {
        $draft = $this->owned($request, $questionnaire);
        abort_unless(Questionnaire::versioningAvailable(), 409, 'El esquema de publicación aún no está disponible.');
        $revision = $request->validate(['lifecycle' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/D']])['lifecycle'];
        return response()->json(['archived' => true, 'lifecycle' => $this->publishing->archive($draft, $revision)]);
    }

    private function previewView(Questionnaire $questionnaire, array $snapshot, array $urls, ?QuestionnaireVersion $version): Response
    {
        return response()->view('questionnaires.preview', compact('questionnaire', 'snapshot', 'urls', 'version'))
            ->header('Cache-Control', 'private, no-store');
    }

    private function owned(Request $request, int $questionnaire): Questionnaire
    {
        abort_unless($request->user()->isProfessional(), 403);
        return $request->user()->professionalProfile()->firstOrFail()->questionnaires()->findOrFail($questionnaire);
    }
}
