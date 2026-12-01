<?php

namespace Tests\Concerns;

use App\Models\Questionnaire;
use App\Models\QuestionnaireVersion;

trait CreatesAssignedPublication
{
    private function createAssignedPublication(Questionnaire $questionnaire): QuestionnaireVersion
    {
        return $questionnaire->versions()->create([
            'number' => 1,
            'origin' => QuestionnaireVersion::PUBLICATION,
            'audience' => Questionnaire::VISIBILITY_ASSIGNED,
            'draft_revision' => str_repeat('a', 64),
            'snapshot' => ['title' => $questionnaire->title, 'questions' => []],
            'image_paths' => [],
            'captured_at' => now(),
            'published_at' => now(),
        ]);
    }
}
