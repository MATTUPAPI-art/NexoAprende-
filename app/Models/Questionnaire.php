<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

#[Fillable([
    'title',
    'description',
    'instructions',
    'is_active',
    'visibility',
])]
class Questionnaire extends Model
{
    public const TITLE_LIMIT = 120;
    public const DESCRIPTION_LIMIT = 1000;
    public const INSTRUCTIONS_LIMIT = 1500;
    public const QUESTION_POSITION_LIMIT = 32767;

    public const VISIBILITY_PRIVATE = 'private';

    public const VISIBILITY_PUBLIC = 'public';

    public const VISIBILITY_ASSIGNED = 'assigned';

    protected $attributes = [
        'visibility' => self::VISIBILITY_PRIVATE,
    ];

    public function editorMetadata(): array
    {
        return $this->only(['title', 'description', 'instructions', 'visibility', 'is_active']);
    }

    public function metadataRevision(): string
    {
        return hash('sha256', json_encode([$this->getKey(), $this->editorMetadata()], JSON_THROW_ON_ERROR));
    }

    public function editorStructure(): array
    {
        $questions = $this->relationLoaded('questions')
            ? $this->questions
            : $this->questions()->get(['id', 'position']);
        $entries = $questions->map(fn (QuestionnaireQuestion $question) => [
            (int) $question->id,
            $question->position,
        ])->values()->all();

        return [
            'ids' => array_column($entries, 0),
            'revision' => hash('sha256', json_encode([$this->id, $entries], JSON_THROW_ON_ERROR)),
        ];
    }

    // Call inside a transaction, before locking any questions or options.
    public function lockForMutation(): self
    {
        return $this->newQuery()->lockForUpdate()->findOrFail($this->getKey());
    }

    // The caller must hold the questionnaire lock across the check and write.
    public function assertContentEditable(): void
    {
        if ($this->assignments()->exists()) {
            throw ValidationException::withMessages([
                'questionnaire' => 'Este cuestionario está bloqueado porque tiene asignaciones registradas.',
            ]);
        }
    }

    public function professionalProfile(): BelongsTo
    {
        return $this->belongsTo(ProfessionalProfile::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(
            QuestionnaireQuestion::class
        )->orderBy('position')->orderBy('id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(
            QuestionnaireAssignment::class
        );
    }

    public function isPrivate(): bool
    {
        return $this->visibility === self::VISIBILITY_PRIVATE;
    }

    public function isPublic(): bool
    {
        return $this->visibility === self::VISIBILITY_PUBLIC;
    }

    public function isAssigned(): bool
    {
        return $this->visibility === self::VISIBILITY_ASSIGNED;
    }

    public function visibilityLabel(): string
    {
        return match ($this->visibility) {
            self::VISIBILITY_PUBLIC => 'Público',
            self::VISIBILITY_ASSIGNED => 'Personalizado',
            default => 'Privado',
        };
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
