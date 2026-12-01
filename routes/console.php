<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Models\Questionnaire;
use App\Services\QuestionnairePublishing;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('questionnaires:transition {questionnaire} {--apply} {--expected=}', function (QuestionnairePublishing $publishing): int {
    if (!Questionnaire::versioningAvailable()) {
        $this->error('El esquema de versiones no está disponible.');
        return 1;
    }
    $id = (string) $this->argument('questionnaire');
    $questionnaire = ctype_digit($id) ? Questionnaire::with('questions.options')->find($id) : null;
    if (!$questionnaire) {
        $this->error('El cuestionario no existe.');
        return 1;
    }
    $pending = $questionnaire->assignments()->whereNull('questionnaire_version_id')->count();
    $this->line('Asignaciones sin versión: '.$pending);
    $this->line('Huella del borrador: '.$publishing->fingerprint($questionnaire));
    if (!$this->option('apply')) {
        return 0;
    }
    $expected = $this->option('expected');
    if (!is_string($expected) || !preg_match('/^[a-f0-9]{64}$/D', $expected)) {
        $this->error('Indica la huella de una inspección revisada mediante --expected.');
        return 1;
    }
    try {
        $this->info('Asignaciones vinculadas: '.$publishing->transitionLegacyAssignments($questionnaire, $expected));
    } catch (Illuminate\Validation\ValidationException $error) {
        $this->error($error->getMessage());
        return 1;
    }
    return 0;
})->purpose('Inspeccionar o vincular explícitamente asignaciones antiguas de un cuestionario');
