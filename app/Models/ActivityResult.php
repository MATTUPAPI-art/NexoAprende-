<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ActivityResult extends Model
{
    protected $fillable = [
        'activity_code',
        'correct_answers',
        'errors',
        'attempts',
        'duration_seconds',
        'level',
        'completed',
        'game_version',
        'hints_used',
    ];

    /**
     * Perfil infantil al que pertenece el resultado.
     */
    public function childProfile(): BelongsTo
    {
        return $this->belongsTo(ChildProfile::class);
    }

    public function gameAttempt(): HasOne
    {
        return $this->hasOne(EducationalGameAttempt::class);
    }

    /**
     * Conversiones de atributos.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'correct_answers' => 'integer',
            'errors' => 'integer',
            'attempts' => 'integer',
            'duration_seconds' => 'integer',
            'level' => 'integer',
            'completed' => 'boolean',
            'game_version' => 'integer',
            'hints_used' => 'integer',
        ];
    }
}
