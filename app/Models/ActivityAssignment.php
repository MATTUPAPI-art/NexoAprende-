<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

#[Fillable(['child_profile_id', 'professional_profile_id', 'activity_code', 'instructions', 'completed_at', 'withdrawn_at', 'activity_result_id', 'target_level'])]
class ActivityAssignment extends Model
{
    public static function available(): bool
    {
        return Schema::hasTable('activity_assignments');
    }

    public function scopeConsented(Builder $query): Builder
    {
        return $query->whereExists(function ($pivot) {
            $pivot->selectRaw('1')->from('child_profile_professional')
                ->whereColumn('child_profile_professional.child_profile_id', 'activity_assignments.child_profile_id')
                ->whereColumn('child_profile_professional.professional_profile_id', 'activity_assignments.professional_profile_id');
            ProfessionalConsent::restrict($pivot, 'allow_progress');
        });
    }

    public static function ensureConsent(int $professional, int $child, bool $lock = false): void
    {
        $consent = DB::table('child_profile_professional')->where('professional_profile_id', $professional)->where('child_profile_id', $child);
        ProfessionalConsent::restrict($consent, 'allow_progress');
        abort_unless(($lock ? $consent->lockForUpdate() : $consent)->first(), 404);
    }

    public function result(): BelongsTo
    {
        return $this->belongsTo(ActivityResult::class, 'activity_result_id');
    }

    public function wasCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    protected function casts(): array
    {
        return ['completed_at' => 'datetime', 'withdrawn_at' => 'datetime', 'target_level' => 'integer'];
    }
}
