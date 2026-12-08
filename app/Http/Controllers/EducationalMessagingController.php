<?php

namespace App\Http\Controllers;

use App\Models\ChildProfile;
use App\Models\ProfessionalConsent;
use App\Services\EducationalInbox;
use App\Services\EducationalMessaging;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EducationalMessagingController extends Controller
{
    public static function available(): bool
    {
        return EducationalMessaging::available();
    }

    public function index(Request $request): View
    {
        $threads = $this->permitted($request)->orderByDesc('thread.updated_at')->select(
            'thread.id', 'student.name as student_name', 'professional_user.name as professional_name'
        )->simplePaginate(15);

        return view('messaging.index', compact('threads'));
    }

    public function enable(Request $request, int $childProfile, int $professional): RedirectResponse
    {
        abort_unless(self::available() && $request->user()->isTutor() && !$request->user()->isSuspended(), 404);
        $request->validate(['permission' => ['accepted']]);
        $thread = DB::transaction(function () use ($request, $childProfile, $professional): int {
            $profile = ChildProfile::lockOwned($childProfile, $request->user()->id);
            abort_if($profile->autonomous_at, 404);
            $grant = ProfessionalConsent::where('child_profile_id', $profile->id)
                ->where('professional_profile_id', $professional)->where('status', 'active')->where('allow_progress', true)
                ->latest('id')->lockForUpdate()->firstOrFail();
            abort_unless($profile->professionals()->whereKey($professional)->wherePivot('allow_progress', true)
                ->where('verified', true)->whereHas('user', fn ($user) => $user->where('role', 'professional')
                    ->whereNull('suspended_at')->whereNotNull('email_verified_at'))->exists(), 404);
            $existing = $this->permitted($request)->where('thread.consent_id', $grant->id)->value('thread.id');

            return $existing ?? DB::table('educational_conversations')->insertGetId([
                'child_profile_id' => $profile->id, 'professional_profile_id' => $professional,
                'owner_id' => $profile->user_id, 'consent_id' => $grant->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        return redirect()->route('educational-messages.show', $thread);
    }

    public function show(Request $request, int $thread, EducationalInbox $inbox): View
    {
        $conversation = $this->accessible($request, $thread);
        $messages = DB::table('educational_messages')->where('educational_conversation_id', $thread)
            ->orderByDesc('id')->simplePaginate(25);
        if ($messages->onFirstPage() && ($latest = $messages->first())) {
            $inbox->markConversationRead($request->user(), $thread, $latest->id);
        }

        return view('messaging.show', compact('conversation', 'messages'));
    }

    public function send(Request $request, int $thread): RedirectResponse
    {
        $data = $request->validate(['message' => ['required', 'string', 'min:2', 'max:1200'],
            'kind' => ['required', 'in:message,observation,encouragement']]);
        abort_unless($request->user()->isProfessional() || $data['kind'] === 'message', 403);
        $conversation = $this->accessible($request, $thread);
        DB::transaction(function () use ($request, $thread, $conversation, $data): void {
            ChildProfile::lockOwned($conversation->child_profile_id, $conversation->owner_id);
            $this->accessible($request, $thread);
            DB::table('educational_messages')->insert([
                'educational_conversation_id' => $thread, 'sender_id' => $request->user()->id,
                'kind' => $data['kind'], 'body' => Crypt::encryptString($data['message']),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('educational_conversations')->where('id', $thread)->update(['updated_at' => now()]);
        });

        return redirect()->route('educational-messages.show', $thread);
    }

    public function close(Request $request, int $thread): RedirectResponse
    {
        abort_unless($request->user()->isTutor(), 403);
        $conversation = $this->accessible($request, $thread);
        DB::transaction(function () use ($request, $thread, $conversation): void {
            ChildProfile::lockOwned($conversation->child_profile_id, $conversation->owner_id);
            $this->accessible($request, $thread);
            DB::table('educational_conversations')->where('id', $thread)->update(['closed_at' => now()]);
        });

        return redirect()->route('educational-messages.index');
    }

    private function accessible(Request $request, int $thread): object
    {
        $conversation = $this->permitted($request)->where('thread.id', $thread)->select('thread.*',
            'student.name as student_name', 'professional_user.name as professional_name')->first();
        abort_unless($conversation, 404);

        return $conversation;
    }

    private function permitted(Request $request): Builder
    {
        abort_if($request->session()->has('student.supervision'), 404);

        return EducationalMessaging::conversations($request->user());
    }
}
