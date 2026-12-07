<?php

namespace App\Http\Controllers;

use App\Services\FoxyGuide;
use App\Services\FoxyConversation;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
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
        $data = $request->validate(['question' => ['required', 'string', 'min:3', 'max:400']]);
        $history = $this->history($request);
        $answer = $conversation->ask($data['question'], $history);
        if ($answer['status'] !== 'generated') {
            return $this->render($request, chatStatus: $answer);
        }

        $history[] = ['question' => $data['question'], 'answer' => $answer['text']];
        $request->session()->put('foxy.conversation', Crypt::encryptString(json_encode([
            'actor' => $request->user()->getAuthIdentifier(), 'expires' => now()->addMinutes(20)->timestamp,
            'turns' => array_slice($history, -3),
        ], JSON_THROW_ON_ERROR)));

        return redirect()->to(route('foxy.show').'#conversation');
    }

    public function reset(Request $request): RedirectResponse
    {
        $this->authorizeAdult($request);
        $request->session()->forget('foxy.conversation');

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
        return view('foxy.guide', ['situations' => FoxyGuide::SITUATIONS, 'answer' => $answer, 'scenario' => $scenario,
            'history' => $this->history($request), 'chatStatus' => $chatStatus]);
    }
}
