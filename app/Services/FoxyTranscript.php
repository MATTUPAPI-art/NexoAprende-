<?php

namespace App\Services;

use App\Models\ChildProfile;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class FoxyTranscript
{
    public static function read(Request $request, ?ChildProfile $profile): array
    {
        $key = self::key($request, $profile);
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

        return $payload['turns'] ?? [];
    }

    private static function key(Request $request, ?ChildProfile $profile): string
    {
        if ($profile && $request->attributes->get('supervised_profile')?->id === $profile->id) {
            return 'foxy.student_conversations.'.$profile->id;
        }

        return $profile ? 'foxy.profile_conversations.'.$profile->id : 'foxy.conversation';
    }

    public static function remember(Request $request, ?ChildProfile $profile, array $history, string $question, array $answer): void
    {
        $history[] = ['question' => $question, 'answer' => $answer['text'], 'status' => $answer['status']];
        $request->session()->put(self::key($request, $profile), Crypt::encryptString(json_encode([
            'actor' => $request->user()->getAuthIdentifier(), 'role' => $request->user()->role,
            'profile' => $profile?->id, 'expires' => now()->addMinutes(20)->timestamp,
            'turns' => array_slice($history, -3),
        ], JSON_THROW_ON_ERROR)));
    }

    public static function clear(Request $request, ?ChildProfile $profile): void
    {
        $request->session()->forget(self::key($request, $profile));
    }
}
