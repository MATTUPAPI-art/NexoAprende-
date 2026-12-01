<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['number', 'origin', 'audience', 'published_by', 'draft_revision', 'snapshot', 'image_paths', 'captured_at', 'published_at'])]
class QuestionnaireVersion extends Model
{
    public const PUBLICATION = 'publication';
    public const LEGACY_ASSIGNMENT = 'legacy_assignment';

    public $timestamps = false;

    protected $hidden = ['image_paths'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Las versiones son inmutables.'));
        static::deleting(fn () => throw new \LogicException('Las versiones no se eliminan desde la aplicación.'));
    }

    public function questionnaire(): BelongsTo
    {
        return $this->belongsTo(Questionnaire::class);
    }

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'image_paths' => 'array',
            'captured_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }
}
