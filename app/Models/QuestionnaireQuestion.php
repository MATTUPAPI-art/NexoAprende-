<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'question_text',
    'question_type',
    'is_required',
    'position',
    'image_path',
    'settings',
])]
class QuestionnaireQuestion extends Model
{
    protected $hidden = ['image_path'];

    public const TYPE_WRITTEN = 'written';

    public const TYPE_LONG_TEXT = 'long_text';

    public const TYPE_SINGLE_CHOICE = 'single_choice';

    public const TYPE_MULTIPLE_CHOICE = 'multiple_choice';

    public const TYPE_DROPDOWN = 'dropdown';

    public const TYPE_IMAGE_CHOICE = 'image_choice';

    public const TYPE_LINEAR_SCALE = 'linear_scale';

    public const TYPE_RATING = 'rating';

    public const TYPE_DATE = 'date';

    public const TYPE_TIME = 'time';

    public const TYPES = [
        self::TYPE_WRITTEN,
        self::TYPE_LONG_TEXT,
        self::TYPE_SINGLE_CHOICE,
        self::TYPE_MULTIPLE_CHOICE,
        self::TYPE_DROPDOWN,
        self::TYPE_IMAGE_CHOICE,
        self::TYPE_LINEAR_SCALE,
        self::TYPE_RATING,
        self::TYPE_DATE,
        self::TYPE_TIME,
    ];

    public function questionnaire(): BelongsTo
    {
        return $this->belongsTo(Questionnaire::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(
            QuestionOption::class
        )->orderBy('position')->orderBy('id');
    }

    public function usesOptions(): bool
    {
        return in_array(
            $this->question_type,
            [
                self::TYPE_SINGLE_CHOICE,
                self::TYPE_MULTIPLE_CHOICE,
                self::TYPE_DROPDOWN,
                self::TYPE_IMAGE_CHOICE,
            ],
            true
        );
    }

    public function typeLabel(): string
    {
        return match ($this->question_type) {
            self::TYPE_WRITTEN => 'Respuesta corta',
            self::TYPE_LONG_TEXT => 'Respuesta larga',
            self::TYPE_SINGLE_CHOICE => 'Selección única',
            self::TYPE_MULTIPLE_CHOICE => 'Selección múltiple',
            self::TYPE_DROPDOWN => 'Lista desplegable',
            self::TYPE_IMAGE_CHOICE => 'Selección de imágenes',
            self::TYPE_LINEAR_SCALE => 'Escala lineal',
            self::TYPE_RATING => 'Calificación',
            self::TYPE_DATE => 'Fecha',
            self::TYPE_TIME => 'Hora',
            default => 'Respuesta escrita',
        };
    }

    public function hasImage(): bool
    {
        return filled($this->image_path);
    }

    public function editorRevision(): string
    {
        // Include option identity, order and media even when question text is unchanged.
        return hash('sha256', json_encode([
            $this->id,
            $this->question_text,
            $this->question_type,
            $this->is_required,
            $this->settings,
            $this->image_path,
            $this->options->map(fn (QuestionOption $option) => [
                $option->id,
                $option->position,
                $option->option_text,
                $option->image_path,
            ])->all(),
        ], JSON_THROW_ON_ERROR));
    }

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'position' => 'integer',
            'settings' => 'array',
        ];
    }
}
