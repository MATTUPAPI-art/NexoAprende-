<?php

namespace App\Services;

use App\Models\ActivityAssignment;
use App\Models\ActivityResult;
use App\Models\ProfessionalConsent;
use App\Models\QuestionnaireAssignment;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EducationalInbox
{
    public static function available(): bool
    {
        return Schema::hasTable('educational_notifications');
    }

    public function events(User $user): Collection
    {
        $events = collect();
        if (!self::available() || (!$user->isTutor() && !$user->isProfessional())) {
            return $events;
        }

        $since = now()->subDays(30);
        $profiles = $user->childProfiles()->select('id');
        $professional = $user->isProfessional() ? $user->professionalProfile()->value('id') : null;
        if ($user->isProfessional() && !$professional) {
            return $events;
        }
        $add = function ($key, $date, $label, $url) use ($events): void {
            $events->put($key, compact('date', 'label', 'url'));
        };

        if (EducationalMessaging::available()) {
            foreach (EducationalMessaging::latestIncoming($user)->where('message.created_at', '>=', $since)
                ->orderByDesc('message.id')->limit(100)->get() as $message) {
                $add('message:'.$message->message_id, $message->created_at, 'Nuevo mensaje educativo',
                    route('educational-messages.show', $message->thread_id));
            }
        }

        $activities = ActivityAssignment::consented()->whereNull('withdrawn_at')
            ->where(fn ($query) => $query->where('created_at', '>=', $since)->orWhere('completed_at', '>=', $since))
            ->when($professional, fn ($q) => $q->where('professional_profile_id', $professional), fn ($q) => $q->whereIn('child_profile_id', $profiles))
            ->latest('id')->limit(100)->get();
        foreach ($activities as $item) {
            $url = $professional ? route('professional.child-profiles.progress', $item->child_profile_id) : route('activity-assignments.index', $item->child_profile_id);
            if (!$professional) {
                $add('activity:'.$item->id, $item->created_at, 'Actividad asignada', $url);
            }
            if ($item->completed_at) {
                $add('completion:'.$item->id, $item->completed_at, 'Actividad completada', $url);
            }
        }

        if (!$professional) {
            foreach (ActivityResult::whereIn('child_profile_id', $profiles)->where('completed', true)->where('created_at', '>=', $since)
                ->whereNotExists(fn ($assignment) => $assignment->selectRaw('1')->from('activity_assignments')
                    ->whereColumn('activity_assignments.activity_result_id', 'activity_results.id'))
                ->latest('id')->limit(100)->get() as $result) {
                $add('practice:'.$result->id, $result->created_at, 'Práctica completada', route('child-profiles.progress', $result->child_profile_id));
            }
            foreach (QuestionnaireAssignment::whereIn('child_profile_id', $profiles)->whereNotNull('questionnaire_version_id')
                ->where('assigned_at', '>=', $since)->whereExists(function ($pivot) {
                    $pivot->selectRaw('1')->from('child_profile_professional')
                        ->join('questionnaires', 'questionnaires.professional_profile_id', '=', 'child_profile_professional.professional_profile_id')
                        ->whereColumn('child_profile_professional.child_profile_id', 'questionnaire_assignments.child_profile_id')
                        ->whereColumn('questionnaires.id', 'questionnaire_assignments.questionnaire_id');
                    ProfessionalConsent::restrict($pivot, 'allow_questionnaires');
                })->latest('id')->limit(100)->get() as $item) {
                $add('questionnaire:'.$item->id, $item->assigned_at, 'Cuestionario asignado', route('assigned-questionnaires.show', $item));
            }
            foreach ($user->childProfiles()->whereNotNull('routine_weekly_target')->orderBy('id')->limit(50)->get() as $profile) {
                if (StudentExperience::completedRoutine($profile) < $profile->routine_weekly_target) {
                    $add('routine:'.$profile->id.':'.now()->format('oW'), now()->startOfWeek(), 'Meta semanal pendiente', route('child-profiles.routine', $profile));
                }
            }
        } else {
            foreach (QuestionnaireAssignment::whereNotNull('questionnaire_version_id')->where('completed_at', '>=', $since)
                ->whereHas('response')->whereHas('questionnaire', fn ($q) => $q->where('professional_profile_id', $professional))
                ->whereExists(function ($pivot) use ($professional) {
                    $pivot->selectRaw('1')->from('child_profile_professional')->where('professional_profile_id', $professional)
                        ->whereColumn('child_profile_professional.child_profile_id', 'questionnaire_assignments.child_profile_id');
                    ProfessionalConsent::restrict($pivot, 'allow_questionnaires');
                })->latest('id')->limit(100)->get() as $assignment) {
                $add('response:'.$assignment->id, $assignment->completed_at, 'Cuestionario respondido', route('professional.questionnaires.results.show', $assignment));
            }
        }

        foreach (ProfessionalConsent::query()->when($professional, fn ($q) => $q->where('professional_profile_id', $professional),
            fn ($q) => $q->whereIn('child_profile_id', $profiles))->where(fn ($q) => $q->where('requested_at', '>=', $since)
                ->orWhere('accepted_at', '>=', $since)->orWhere('closed_at', '>=', $since))->latest('id')->limit(100)->get() as $item) {
            $url = $professional ? route('professional.invitations') : route('child-profiles.professionals', $item->child_profile_id);
            $event = match ($item->status) {
                'pending' => [$item->requested_at, $professional ? 'Nueva solicitud profesional' : 'Solicitud pendiente de aceptación'],
                'active' => [$item->accepted_at, 'Consentimiento aceptado'],
                'declined' => [$item->closed_at, 'Solicitud rechazada'],
                default => [$item->closed_at, 'Consentimiento retirado'],
            };
            if ($event[0]) {
                $add('consent:'.$item->id.':'.$item->status, $event[0], $event[1], $url);
            }
        }

        return $events;
    }

    public function sync(User $user): array
    {
        $events = $this->events($user);
        if ($events->isEmpty()) {
            return [$events, DB::table('educational_notifications')->whereRaw('1=0')];
        }
        $rows = $events->map(fn ($event, $key) => ['user_id' => $user->id, 'event_key' => $key, 'occurred_at' => $event['date']])->values()->all();
        DB::table('educational_notifications')->insertOrIgnore($rows);

        return [$events, DB::table('educational_notifications')->where('user_id', $user->id)->whereIn('event_key', $events->keys())];
    }

    public function unreadCounts(User $user): array
    {
        [, $items] = $this->sync($user);
        $unread = $items->whereNull('read_at');

        return ['notifications' => (clone $unread)->count(), 'cursor' => (int) (clone $unread)->max('id'),
            'message_threads' => $unread->where('event_key', 'like', 'message:%')->count()];
    }

    public function markConversationRead(User $user, int $thread, int $lastVisible): void
    {
        if (!self::available()) {
            return;
        }
        $message = EducationalMessaging::latestIncoming($user)->where('thread.id', $thread)
            ->where('message.id', '<=', $lastVisible)
            ->where('message.created_at', '>=', now()->subDays(30))->first();
        if (!$message) {
            return;
        }
        $key = ['user_id' => $user->id, 'event_key' => 'message:'.$message->message_id];
        DB::table('educational_notifications')->insertOrIgnore($key + [
            'occurred_at' => $message->created_at, 'read_at' => now(),
        ]);
        DB::table('educational_notifications')->where($key)->whereNull('read_at')->update(['read_at' => now()]);
    }
}
