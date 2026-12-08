<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EducationalMessaging
{
    public static function available(): bool
    {
        return once(fn () => Schema::hasTable('educational_conversations'));
    }

    public static function conversations(User $user): Builder
    {
        abort_unless(self::available() && ($user->isTutor() || $user->isProfessional()), 404);

        return DB::table('educational_conversations as thread')->join('professional_consents as consent', 'consent.id', '=', 'thread.consent_id')
            ->join('child_profiles as student', 'student.id', '=', 'thread.child_profile_id')
            ->join('users as tutor_user', 'tutor_user.id', '=', 'thread.owner_id')
            ->join('professional_profiles as professional', 'professional.id', '=', 'thread.professional_profile_id')
            ->join('users as professional_user', 'professional_user.id', '=', 'professional.user_id')
            ->whereColumn('student.user_id', 'thread.owner_id')->whereNull('student.autonomous_at')
            ->whereColumn('consent.child_profile_id', 'thread.child_profile_id')
            ->whereColumn('consent.professional_profile_id', 'thread.professional_profile_id')
            ->where('consent.status', 'active')->where('consent.allow_progress', true)
            ->where('professional.verified', true)->whereNull('thread.closed_at')
            ->whereNull('tutor_user.suspended_at')->whereNull('professional_user.suspended_at')
            ->whereNotNull('tutor_user.email_verified_at')->whereNotNull('professional_user.email_verified_at')
            ->where('tutor_user.role', 'tutor')->where('professional_user.role', 'professional')
            ->whereExists(fn (Builder $pivot) => $pivot->from('child_profile_professional')
                ->whereColumn('child_profile_id', 'thread.child_profile_id')
                ->whereColumn('professional_profile_id', 'thread.professional_profile_id')->where('allow_progress', true))
            ->where($user->isTutor() ? 'thread.owner_id' : 'professional.user_id', $user->id);
    }

    public static function latestIncoming(User $user): Builder
    {
        $latest = DB::table('educational_messages')->where('sender_id', '<>', $user->id)
            ->whereColumn('educational_conversation_id', 'thread.id')->orderByDesc('id')->limit(1)->select('id');

        return self::conversations($user)->join('educational_messages as message', 'message.educational_conversation_id', '=', 'thread.id')
            ->where('message.id', '=', $latest)
            ->select('thread.id as thread_id', 'message.id as message_id', 'message.created_at');
    }
}
