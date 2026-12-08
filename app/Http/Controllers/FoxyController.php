<?php

namespace App\Http\Controllers;

use App\Services\FoxyGuide;
use App\Services\FoxyConversation;
use App\Services\LearningRewards;
use App\Models\ChildProfile;
use Illuminate\Contracts\Encryption\DecryptException;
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

        return $this->render($request);
    }

    public function help(Request $request, FoxyGuide $guide): View
    {
        $this->authorizeAdult($request);
        $data = $request->validate(['scenario' => ['required', 'string', Rule::in(array_keys(FoxyGuide::SITUATIONS))]]);

        return $this->render($request, $guide->answer($data['scenario']), $data['scenario']);
    }

    public function chat(Request $request, FoxyConversation $conversation): View|RedirectResponse
    {
        $this->authorizeAdult($request);
        $data = $request->validate(['question' => ['required', 'string', 'min:3', 'max:400'],
            'bonus_profile' => ['nullable', 'integer', 'min:1']]);
        $bonusProfile = isset($data['bonus_profile']) && $request->user()->isTutor() && LearningRewards::available()
            ? $request->user()->childProfiles()->findOrFail($data['bonus_profile']) : null;
        $history = $this->history($request);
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
            return $this->render($request, chatStatus: $answer);
        }
        $request->session()->forget('foxy.redirects');

        $history[] = ['question' => $data['question'], 'answer' => $answer['text']];
        $request->session()->put('foxy.conversation', Crypt::encryptString(json_encode([
            'actor' => $request->user()->getAuthIdentifier(), 'expires' => now()->addMinutes(20)->timestamp,
            'turns' => array_slice($history, -3),
        ], JSON_THROW_ON_ERROR)));

        return redirect()->to(route('foxy.show').'#conversation')
            ->with('foxy_bonus', $recognition);
    }

    public function reset(Request $request): RedirectResponse
    {
        $this->authorizeAdult($request);
        $request->session()->forget(['foxy.conversation', 'foxy.redirects']);

        return redirect()->route('foxy.show');
    }

    private function authorizeAdult(Request $request): void
    {
        abort_unless(!$request->session()->has('student.supervision')
            && ($request->user()->isTutor() || $request->user()->isProfessional()), 403);
    }

    private function history(Request $request): array
    {
        $data = $request->session()->get('foxy.conversation');
        try {
            $payload = is_string($data) ? json_decode(Crypt::decryptString($data), true) : null;
        } catch (DecryptException) {
            $payload = null;
        }
        if (($payload['actor'] ?? null) !== $request->user()->getAuthIdentifier() || ($payload['expires'] ?? 0) <= now()->timestamp) {
            $request->session()->forget('foxy.conversation');
            return [];
        }

        return $payload['turns'];
    }

    private function render(Request $request, ?array $answer = null, ?string $scenario = null, ?array $chatStatus = null): View
    {
        $rewardProfiles = $request->user()->isTutor() && LearningRewards::available()
            ? $request->user()->childProfiles()->orderBy('name')->get(['id', 'name']) : collect();

        return view('foxy.guide', ['situations' => FoxyGuide::SITUATIONS, 'answer' => $answer, 'scenario' => $scenario,
            'history' => $this->history($request), 'chatStatus' => $chatStatus, 'rewardProfiles' => $rewardProfiles]);
    }
}
