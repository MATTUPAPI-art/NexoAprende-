<?php

namespace App\Http\Controllers;

use App\Models\QuestionnaireAssignment;
use App\Models\ProfessionalConsent;
use App\Services\QuestionnaireAnswers;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use App\Models\QuestionnaireResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QuestionnaireResponseController extends Controller
{
    public function index(Request $request, int $childProfile): Response
    {
        abort_unless($request->user()->isTutor(), 403);
        abort_unless(QuestionnaireAssignment::responsesAvailable(), 404);
        $profile = $request->user()->childProfiles()->findOrFail($childProfile);
        $assignments = $profile->questionnaireAssignments()->whereHas('version')
            ->whereHas('questionnaire.professionalProfile.childProfiles', function ($query) use ($profile) {
                ProfessionalConsent::restrict($query, 'allow_questionnaires');
                $query->where('child_profiles.id', $profile->id);
            })
            ->with('version')->latest('assigned_at')->paginate(15);

        return response()->view('questionnaires.assigned-list', compact('profile', 'assignments'))->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, int $assignment): Response
    {
        abort_unless($request->user()->isTutor(), 403);
        $record = $this->accessible($request, $assignment);
        return $this->render($record, $record->response);
    }

    public function store(Request $request, int $assignment, QuestionnaireAnswers $validator): RedirectResponse|Response
    {
        abort_unless($request->user()->isTutor(), 403);
        $result = DB::transaction(function () use ($request, $assignment, $validator) {
            $record = $this->accessible($request, $assignment, true);
            try {
                $input = $request->validate(['answers' => ['sometimes', 'array', 'max:'.count($record->version->snapshot['questions'])]]);
                $answers = $validator->validate($record->version->snapshot['questions'], $input['answers'] ?? []);
            } catch (ValidationException $error) {
                if ($request->expectsJson()) throw $error;
                return $this->render($record, null, [
                    'errors' => (new ViewErrorBag())->put('default', $error->validator->errors()),
                    'attempt' => $input['answers'] ?? [],
                ], 422);
            }
            if ($record->isCompleted()) {
                abort_unless($record->response?->answers === $answers, 409, 'Esta asignación ya tiene una respuesta.');
                return $record;
            }
            $now = now();
            $record->response()->create([
                'questionnaire_version_id' => $record->questionnaire_version_id, 'answers' => $answers, 'submitted_at' => $now,
            ]);
            $record->update(['completed_at' => $now]);
            \App\Services\LearningRewards::earn($record->child_profile_id, 'questionnaire:'.$record->id, 2);
            return $record;
        });
        return $result instanceof Response ? $result : redirect()->route('assigned-questionnaires.show', $result);
    }

    public function result(Request $request, int $assignment): Response
    {
        abort_unless($request->user()->isProfessional(), 403);
        $record = $this->accessible($request, $assignment);
        $submission = $record->response;
        if (!$submission) {
            return response()->view('questionnaires.responses', ['questionnaire' => $record->questionnaire,
                'assignments' => collect(), 'state' => 'empty'])->header('Cache-Control', 'private, no-store');
        }
        return $this->render($record, $submission);
    }

    public function results(Request $request, int $questionnaire): Response
    {
        abort_unless($request->user()->isProfessional() && QuestionnaireAssignment::responsesAvailable(), 404);
        $questionnaire = $request->user()->professionalProfile()->firstOrFail()->questionnaires()->findOrFail($questionnaire);
        $assignments = $questionnaire->assignments()->whereHas('version')->whereHas('response');
        $allowed = $request->user()->professionalProfile->childProfiles();
        ProfessionalConsent::restrict($allowed, 'allow_questionnaires');
        $visible = (clone $assignments)->whereIn('child_profile_id', $allowed->select('child_profiles.id')->getQuery());
        $state = !$questionnaire->versions()->exists() ? 'draft'
            : ($visible->exists() ? 'available' : ($assignments->exists() ? 'restricted' : 'empty'));
        $page = $visible->with(['childProfile:id,name', 'version', 'response'])->latest('id')->simplePaginate(20);

        return response()->view('questionnaires.responses', ['questionnaire' => $questionnaire, 'assignments' => $page, 'state' => $state])
            ->header('Cache-Control', 'private, no-store');
    }

    public function image(Request $request, int $assignment, string $asset): StreamedResponse
    {
        $record = $this->accessible($request, $assignment);
        $path = $record->version->image_paths[$asset] ?? null;
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);
        return $disk->response($path, 'imagen.webp', [
            'Content-Type' => 'image/webp', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function accessible(Request $request, int $assignment, bool $lock = false): QuestionnaireAssignment
    {
        $user = $request->user();
        abort_unless($user->isTutor() || $user->isProfessional(), 403);
        abort_unless(QuestionnaireAssignment::responsesAvailable(), 404);
        $query = QuestionnaireAssignment::query()->whereNotNull('questionnaire_version_id');
        if ($user->isTutor()) {
            $query->whereHas('childProfile', fn ($profile) => $profile->where('user_id', $user->id));
        } else {
            $query->whereHas('questionnaire.professionalProfile', fn ($profile) => $profile->where('user_id', $user->id));
        }
        $record = $query->findOrFail($assignment);
        if ($lock) {
            $record->questionnaire->lockForMutation();
            $record = $query->lockForUpdate()->findOrFail($assignment);
        }
        $consent = DB::table('child_profile_professional')->where('child_profile_id', $record->child_profile_id)
            ->where('professional_profile_id', $record->questionnaire->professional_profile_id);
        ProfessionalConsent::restrict($consent, 'allow_questionnaires');
        abort_unless(($lock ? $consent->lockForUpdate() : $consent)->first(), 404);
        if ($lock && $user->isTutor()) {
            abort_unless($user->childProfiles()->whereKey($record->child_profile_id)->exists(), 404);
        }
        return $record->load('version');
    }

    private function render(QuestionnaireAssignment $assignment, ?QuestionnaireResponse $submission, array $context = [], int $status = 200): Response
    {
        $snapshot = $assignment->version->snapshot;
        return response()->view('questionnaires.assigned', compact('assignment', 'snapshot', 'submission') + $context, $status)
            ->header('Cache-Control', 'private, no-store');
    }
}
