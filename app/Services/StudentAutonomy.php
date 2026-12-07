<?php

namespace App\Services;

use App\Models\ChildProfile;
use App\Models\ProfessionalConsent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StudentAutonomy
{
    public static function available(): bool
    {
        return Schema::hasTable('student_autonomy_transfers') && ProfessionalConsent::available();
    }

    public function offer(int $profileId, int $recipientId): void
    {
        DB::transaction(function () use ($profileId, $recipientId): void {
            $profile = $this->lockProfile($profileId);
            $recipient = User::query()->findOrFail($recipientId);
            abort_unless($profile->age === 18 && !$profile->autonomous_at && $recipient->isTutor()
                && $recipient->hasVerifiedEmail() && $profile->user_id !== $recipient->id, 422);
            $existing = DB::table('student_autonomy_transfers')->where('child_profile_id', $profileId)->first();
            abort_if($existing && now()->lt($existing->expires_at), 409);
            DB::table('student_autonomy_transfers')->updateOrInsert(['child_profile_id' => $profileId], [
                'requester_id' => $profile->user_id, 'recipient_id' => $recipient->id,
                'expires_at' => now()->addDays(3), 'tutor_confirmed_at' => null, 'accepted_at' => null,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        });
    }

    public function decide(User $actor, int $id, string $decision): void
    {
        DB::transaction(function () use ($actor, $id, $decision): void {
            $transfers = DB::table('student_autonomy_transfers');
            $participant = $decision === 'accept' ? 'recipient_id' : 'requester_id';
            $query = $transfers->where('id', $id)->where($participant, $actor->id);
            $original = (clone $query)->first();
            abort_unless($original, 404);
            $profile = $this->lockProfile($original->child_profile_id);
            $transfer = (clone $query)->first();
            abort_unless($transfer && $profile->user_id === $transfer->requester_id && $profile->age === 18
                && !$profile->autonomous_at && !$transfer->accepted_at && now()->lt($transfer->expires_at), 409);

            if ($decision !== 'accept') {
                $query->update($decision === 'cancel'
                    ? ['expires_at' => now(), 'updated_at' => now()]
                    : ['tutor_confirmed_at' => now(), 'updated_at' => now()]);
                return;
            }

            abort_unless($transfer->tutor_confirmed_at, 409);
            $this->revokePriorConsent($profile);
            $profile->forceFill(['user_id' => $actor->id, 'autonomous_at' => now()])->save();
            $query->update(['accepted_at' => now(), 'updated_at' => now()]);
        });
    }

    private function revokePriorConsent(ChildProfile $profile): void
    {
        $records = ProfessionalConsent::query()->where('child_profile_id', $profile->id);
        foreach ($profile->professionals as $professional) {
            if (!(clone $records)->where('professional_profile_id', $professional->id)->where('status', 'active')->exists()) {
                ProfessionalConsent::create([
                    'child_profile_id' => $profile->id, 'professional_profile_id' => $professional->id,
                    'allow_progress' => (bool) $professional->pivot->allow_progress,
                    'allow_questionnaires' => (bool) $professional->pivot->allow_questionnaires,
                    'status' => 'revoked', 'legacy' => true, 'closed_at' => now(),
                ]);
            }
        }
        $records->whereIn('status', ['pending', 'active'])->update(['status' => 'revoked', 'closed_at' => now()]);
        $profile->professionals()->detach();
    }

    private function lockProfile(int $id): ChildProfile
    {
        $query = ChildProfile::query();
        $lock = $query->getModel()->getConnection()->getDriverName() === 'pgsql' ? 'for no key update' : true;

        return $query->lock($lock)->findOrFail($id);
    }
}
