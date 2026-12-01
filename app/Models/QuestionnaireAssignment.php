<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'questionnaire_id',
    'questionnaire_version_id',
    'child_profile_id',
    'assigned_at',
    'completed_at',
])]
class QuestionnaireAssignment extends Model
{
    /**
     * Cuestionario que fue asignado.
     */
    public function questionnaire(): BelongsTo
    {
        return $this->belongsTo(
            Questionnaire::class
        );
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(QuestionnaireVersion::class, 'questionnaire_version_id');
    }

    /**
     * Perfil infantil que debe responderlo.
     */
    public function childProfile(): BelongsTo
    {
        return $this->belongsTo(
            ChildProfile::class
        );
    }

    /**
     * Indicar si el cuestionario ya fue completado.
     */
    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    /**
     * Conversiones de atributos.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }
}
