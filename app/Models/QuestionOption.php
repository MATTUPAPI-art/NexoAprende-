<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'option_text',
    'position',
    'image_path',
])]
class QuestionOption extends Model
{
    protected $hidden = ['image_path'];

    public function question(): BelongsTo
    {
        return $this->belongsTo(
            QuestionnaireQuestion::class,
            'questionnaire_question_id'
        );
    }

    public function hasImage(): bool
    {
        return filled($this->image_path);
    }

    protected function casts(): array
    {
        return [
            'position' => 'integer',
        ];
    }
}
