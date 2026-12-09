<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

class EducationalGameAttempt extends Model
{
    public function levelRevision(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(EducationalLevelRevision::class, 'educational_level_revision_id');
    }

    protected $hidden = ['cards'];

    public static function available(): bool
    {
        return Schema::hasTable('educational_game_attempts');
    }

    public static function openFreeRuns(int $profile): Builder
    {
        return self::where('child_profile_id', $profile)->whereNull('activity_assignment_id')
            ->whereNull('finished_at')->where('created_at', '>=', now()->subDay())->latest('id');
    }

    protected function casts(): array
    {
        return ['cards' => 'array', 'ready' => 'boolean', 'hinted' => 'boolean', 'finished_at' => 'datetime'];
    }
}
