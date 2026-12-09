<?php

namespace App\Http\Controllers;

use App\Services\FoxyGuide;
use App\Services\FoxyConversation;
use App\Services\LearningRewards;
use App\Models\ChildProfile;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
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
        $data = $request->validate(['topic' => ['required', Rule::in(array_keys(FoxyGuide::STUDENT_TOPICS))],
            'question' => ['prohibited'], 'student_profile' => ['prohibited']]);

        return response()->json(['status' => 'guide', 'text' => FoxyGuide::studentTip($profile, $data['topic'])]);
    }

    public function chat(Request $request, FoxyConversation $conversation): View|RedirectResponse|JsonResponse
    {
        $this->authorizeAdult($request);
        $data = $request->validate(['question' => ['required', 'string', 'min:3', 'max:400'],
            'bonus_profile' => ['nullable', 'integer', 'min:1']]);
        $bonusProfile = isset($data['bonus_profile']) && $request->user()->isTutor() && LearningRewards::available()
            ? $request->user()->childProfiles()->findOrFail($data['bonus_profile']) : null;
        $profile = $this->context($request);
        $history = $this->history($request, $profile);
        $answer = $conversation->ask($data['question'], $history);
        $bonus = $bonusProfile && in_array($answer['status'], ['generated', 'guide'], true)
            && DB::transaction(function () use ($bonusProfile): bool {
                $profile = ChildProfile::lockOwned($bonusProfile->id, $bonusProfile->user_id);

                return LearningRewards::recognizeWithFoxy($profile->id);
            });
        $recognition = $bonus ? 'Foxy reconoció el objetivo educativo de ese perfil.' : null;
        if ($answer['status'] !== 'generated') {
            if ($answer['status'] === 'restricted' && $request->session()->increment('foxy.redirects') >= 3) {
                $answer['text'] = '¡Ey, volvamos a explorar! Prueba con una pregunta de aprendizaje o sobre Lúmina.';
            }
            if ($recognition) {
                $request->session()->now('foxy_bonus', $recognition);
            }
            return $request->expectsJson() ? response()->json($answer) : $this->render($request, chatStatus: $answer, profile: $profile);
        }
        $request->session()->forget('foxy.redirects');

        $history[] = ['question' => $data['question'], 'answer' => $answer['text']];
        $request->session()->put($this->historyKey($profile), Crypt::encryptString(json_encode([
            'actor' => $request->user()->getAuthIdentifier(), 'role' => $request->user()->role,
            'profile' => $profile?->id, 'expires' => now()->addMinutes(20)->timestamp,
            'turns' => array_slice($history, -3),
        ], JSON_THROW_ON_ERROR)));

        if ($request->expectsJson()) {
            return response()->json($answer);
        }

        return redirect()->to(route('foxy.show', $profile ? ['student_profile' => $profile->id] : []).'#conversation')
            ->with('foxy_bonus', $recognition);
    }

    public function reset(Request $request): RedirectResponse
    {
        $this->authorizeAdult($request);
        $profile = $this->context($request);
        $request->session()->forget([$this->historyKey($profile), 'foxy.redirects']);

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

    private function history(Request $request, ?ChildProfile $profile): array
    {
        $key = $this->historyKey($profile);
        $data = $request->session()->get($key);
        try {
            $payload = is_string($data) ? json_decode(Crypt::decryptString($data), true) : null;
        } catch (DecryptException) {
            $payload = null;
        }
        if (($payload['actor'] ?? null) !== $request->user()->getAuthIdentifier() || ($payload['role'] ?? null) !== $request->user()->role
            || ($payload['profile'] ?? null) !== $profile?->id || ($payload['expires'] ?? 0) <= now()->timestamp) {
            $request->session()->forget($key);
            return [];
        }

        return $payload['turns'];
    }

    private function historyKey(?ChildProfile $profile): string
    {
        return $profile ? 'foxy.profile_conversations.'.$profile->id : 'foxy.conversation';
    }

    private function render(Request $request, ?array $answer = null, ?string $scenario = null, ?array $chatStatus = null, ?ChildProfile $profile = null): View
    {
        $rewardProfiles = $request->user()->isTutor() && LearningRewards::available()
            ? $request->user()->childProfiles()->orderBy('name')->get(['id', 'name']) : collect();

        return view('foxy.guide', ['situations' => FoxyGuide::SITUATIONS, 'answer' => $answer, 'scenario' => $scenario,
            'history' => $this->history($request, $profile), 'chatStatus' => $chatStatus, 'rewardProfiles' => $rewardProfiles,
            'foxyProfile' => $profile, 'foxyOutfit' => $profile ? LearningRewards::foxyOutfit($profile->id) : null]);
    }
}
