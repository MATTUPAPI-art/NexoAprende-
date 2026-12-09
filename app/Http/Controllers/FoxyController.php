<?php

namespace App\Http\Controllers;

use App\Models\ChildProfile;
use App\Services\FoxyConversation;
use App\Services\FoxyGuide;
use App\Services\FoxyTranscript;
use App\Services\LearningRewards;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FoxyController extends Controller
{
    public function show(Request $request): View
    {
        $this->authorizeAdult($request);

        return $this->render($request, profile: $this->context($request));
    }

    public function help(Request $request, FoxyGuide $guide): View
    {
        $this->authorizeAdult($request);
        $data = $request->validate(['scenario' => ['required', 'string', Rule::in(array_keys(FoxyGuide::SITUATIONS))]]);

        return $this->render($request, $guide->answer($data['scenario']), $data['scenario'], profile: $this->context($request));
    }

    public function student(Request $request): JsonResponse
    {
        $profile = $request->attributes->get('supervised_profile');
        abort_unless($profile, 403);
        $data = $request->validate([
            'topic' => ['required_without:question', 'prohibits:question', 'string', Rule::in(array_keys(FoxyGuide::STUDENT_TOPICS))],
            'question' => ['required_without:topic', 'nullable', 'string', 'min:3', 'max:400'],
            'student_profile' => ['prohibited'],
        ]);
        $topic = $data['topic'] ?? FoxyGuide::studentTopic($data['question']);
        if ($topic === null) {
            return response()->json(['status' => 'restricted',
                'text' => 'Puedo ayudarte a empezar, pedir una pista o tomar una pausa. Prueba una de las preguntas de Ayuda rápida.']);
        }

        $question = FoxyGuide::STUDENT_TOPICS[$topic] ?? 'Hola, Foxy';
        $answer = ['status' => 'guide', 'text' => $topic === 'welcome'
            ? '¡Hola! '.FoxyGuide::WELCOME[$profile->ageGroup()]
            : FoxyGuide::studentTip($profile, $topic)];
        FoxyTranscript::remember($request, $profile, FoxyTranscript::read($request, $profile), $question, $answer);

        return response()->json($answer + ['question' => $question]);
    }

    public function chat(Request $request, FoxyConversation $conversation): View|RedirectResponse|JsonResponse
    {
        $this->authorizeAdult($request);
        $data = $request->validate(['question' => ['required', 'string', 'min:3', 'max:400'],
            'bonus_profile' => ['nullable', 'integer', 'min:1']]);
        $bonusProfile = isset($data['bonus_profile']) && $request->user()->isTutor() && LearningRewards::available()
            ? $request->user()->childProfiles()->findOrFail($data['bonus_profile']) : null;
        $profile = $this->context($request);
        $history = FoxyTranscript::read($request, $profile);
        $answer = $conversation->ask($data['question'], $history);
        $bonus = $bonusProfile && in_array($answer['status'], ['generated', 'guide'], true)
            && DB::transaction(function () use ($bonusProfile): bool {
                $profile = ChildProfile::lockOwned($bonusProfile->id, $bonusProfile->user_id);

                return LearningRewards::recognizeWithFoxy($profile->id);
            });
        $recognition = $bonus ? 'Foxy reconoció el objetivo educativo de ese perfil.' : null;
        if (!in_array($answer['status'], ['generated', 'guide'], true)) {
            if ($answer['status'] === 'restricted' && $request->session()->increment('foxy.redirects') >= 3) {
                $answer['text'] = '¡Ey, volvamos a explorar! Prueba con una pregunta de aprendizaje o sobre Lúmina.';
            }
            return $request->expectsJson() ? response()->json($answer) : $this->render($request, chatStatus: $answer, profile: $profile);
        }
        $request->session()->forget('foxy.redirects');

        FoxyTranscript::remember($request, $profile, $history, $data['question'], $answer);

        if ($request->expectsJson()) {
            return response()->json($recognition ? $answer + ['recognition' => $recognition] : $answer);
        }
        if ($answer['status'] === 'guide') {
            if ($recognition) {
                $request->session()->now('foxy_bonus', $recognition);
            }

            return $this->render($request, profile: $profile);
        }

        return redirect()->to(route('foxy.show', $profile ? ['student_profile' => $profile->id] : []).'#conversation')
            ->with('foxy_bonus', $recognition);
    }

    public function reset(Request $request): RedirectResponse
    {
        $this->authorizeAdult($request);
        $profile = $this->context($request);
        FoxyTranscript::clear($request, $profile);
        $request->session()->forget('foxy.redirects');

        return redirect()->route('foxy.show', $profile ? ['student_profile' => $profile->id] : []);
    }

    private function authorizeAdult(Request $request): void
    {
        abort_unless(!$request->session()->has('student.supervision')
            && ($request->user()->isTutor() || $request->user()->isProfessional()), 403);
    }

    private function context(Request $request): ?ChildProfile
    {
        $id = $request->validate(['student_profile' => ['nullable', 'integer', 'min:1']])['student_profile'] ?? null;
        if ($id === null) {
            return null;
        }
        $profile = FoxyGuide::ownContext($request->user(), (int) $id);
        abort_unless($profile, 404);

        return $profile;
    }

    private function render(Request $request, ?array $answer = null, ?string $scenario = null, ?array $chatStatus = null, ?ChildProfile $profile = null): View
    {
        $rewardProfiles = $request->user()->isTutor() && LearningRewards::available()
            ? $request->user()->childProfiles()->orderBy('name')->get(['id', 'name']) : collect();

        return view('foxy.guide', ['situations' => FoxyGuide::SITUATIONS, 'answer' => $answer, 'scenario' => $scenario,
            'history' => FoxyTranscript::read($request, $profile), 'chatStatus' => $chatStatus, 'rewardProfiles' => $rewardProfiles,
            'foxyProfile' => $profile, 'foxyOutfit' => $profile ? LearningRewards::foxyOutfit($profile->id) : null]);
    }
}
