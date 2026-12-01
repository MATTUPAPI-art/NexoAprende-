<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['questionnaire_version_id', 'answers', 'submitted_at'])]
class QuestionnaireResponse extends Model
{
    public $timestamps = false;

    protected $hidden = ['answers'];

    protected function casts(): array
    {
        return ['answers' => 'array', 'submitted_at' => 'datetime'];
    }
}
