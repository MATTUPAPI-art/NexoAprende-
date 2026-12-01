<?php

namespace App\Services;

use App\Models\Questionnaire;
use App\Models\QuestionnaireQuestion;
use App\Models\QuestionnaireVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class QuestionnairePublishing
{
    public function __construct(private QuestionnaireImageService $images) {}

    public function snapshot(Questionnaire $draft): array
    {
        $paths = [];
        $asset = static function (string $key, ?string $path) use (&$paths): ?string {
            if ($path === null) {
                return null;
            }
            $paths[$key] = $path;
            return $key;
        };
        $questions = [];
        foreach ($draft->questions as $question) {
            $options = [];
            foreach ($question->options as $option) {
                $options[] = [
                    'id' => (int) $option->id,
                    'text' => $option->option_text,
                    'position' => $option->position,
                    'image' => $asset('o-'.$option->id, $option->image_path),
                ];
            }
            $questions[] = [
                'id' => (int) $question->id,
                'text' => $question->question_text,
                'type' => $question->question_type,
                'required' => $question->is_required,
                'position' => $question->position,
                'settings' => $question->settings,
                'image' => $asset('q-'.$question->id, $question->image_path),
                'options' => $options,
            ];
        }

        return [
            'content' => [...$draft->only(['title', 'description', 'instructions']), 'questions' => $questions],
            'paths' => $paths,
        ];
    }

    public function publish(Questionnaire $questionnaire, int $user, array $manifest, string $lifecycle): array
    {
        return $this->withCopies(function (array &$copies, ?int &$versionId) use ($questionnaire, $user, $manifest, $lifecycle): array {
            $draft = $questionnaire->lockForMutation()->load('questions.options');
            $current = $draft->draftManifest();
            abort_unless($current === $manifest, 409, 'El borrador cambió. Abre la versión vigente antes de publicar.');
            $fingerprint = $this->fingerprint($draft);
            $latest = $draft->latestPublication();

            // A repeated request can confirm an already published snapshot, without making another.
            if (!$draft->archived_at && $latest?->draft_revision === $fingerprint) {
                return [$latest, false, $draft->publicationRevision($latest)];
            }
            abort_unless(hash_equals($draft->publicationRevision($latest), $lifecycle), 409, 'El estado de publicación cambió.');
            $draft->assertContentEditable();
            if ($draft->isPublic()) {
                throw ValidationException::withMessages(['audience' => 'La audiencia pública todavía está restringida.']);
            }
            $snapshot = $this->snapshot($draft);
            $this->validatePublication($draft, $snapshot['content']['questions']);
            $version = $this->saveVersion($draft, $snapshot, $fingerprint, $copies, QuestionnaireVersion::PUBLICATION, $user);
            $versionId = $version->id;
            $draft->forceFill(['archived_at' => null])->save();

            return [$version, true, $draft->publicationRevision($version)];
        });
    }

    public function archive(Questionnaire $questionnaire, string $revision): string
    {
        return DB::transaction(function () use ($questionnaire, $revision): string {
            $draft = $questionnaire->lockForMutation();
            $latest = $draft->latestPublication();
            abort_unless(hash_equals($draft->publicationRevision($latest), $revision), 409, 'El estado de publicación cambió.');
            abort_if(!$latest || $draft->archived_at, 409, 'No hay una publicación vigente para archivar.');
            $draft->forceFill(['archived_at' => now()])->save();
            return $draft->publicationRevision($latest);
        });
    }

    public function fingerprint(Questionnaire $draft): string
    {
        return hash('sha256', json_encode($draft->draftManifest(), JSON_THROW_ON_ERROR));
    }

    public function transitionLegacyAssignments(Questionnaire $questionnaire, string $expected): int
    {
        return $this->withCopies(function (array &$copies, ?int &$versionId) use ($questionnaire, $expected): int {
            $draft = $questionnaire->lockForMutation()->load('questions.options');
            $fingerprint = $this->fingerprint($draft);
            if (!hash_equals($fingerprint, $expected)) {
                throw ValidationException::withMessages(['draft' => 'El borrador cambió desde la inspección. Revisa antes de continuar.']);
            }
            $unversioned = $draft->assignments()->whereNull('questionnaire_version_id');
            if (!$unversioned->exists()) {
                return 0;
            }
            $version = $this->saveVersion(
                $draft, $this->snapshot($draft), $fingerprint, $copies, QuestionnaireVersion::LEGACY_ASSIGNMENT,
            );
            $versionId = $version->id;

            return $unversioned->update(['questionnaire_version_id' => $version->id]);
        });
    }

    private function saveVersion(
        Questionnaire $draft, array $snapshot, string $fingerprint, array &$copies, string $origin, ?int $user = null,
    ): QuestionnaireVersion {
        foreach ($snapshot['paths'] as $key => $path) {
            $copies[$key] = $this->images->copyIndependent($path);
        }
        $capture = now();
        return $draft->versions()->create([
            'number' => ($draft->versions()->max('number') ?? 0) + 1,
            'origin' => $origin,
            'audience' => $origin === QuestionnaireVersion::PUBLICATION ? $draft->visibility : Questionnaire::VISIBILITY_ASSIGNED,
            'published_by' => $user,
            'draft_revision' => $fingerprint,
            'snapshot' => $snapshot['content'],
            'image_paths' => $copies,
            'captured_at' => $capture,
            'published_at' => $origin === QuestionnaireVersion::PUBLICATION ? $capture : null,
        ]);
    }

    private function withCopies(callable $operation): mixed
    {
        $copies = [];
        $versionId = null;
        try {
            return DB::transaction(function () use ($operation, &$copies, &$versionId) {
                return $operation($copies, $versionId);
            });
        } catch (Throwable $error) {
            $safeToClean = $versionId === null;
            if ($versionId !== null) {
                try {
                    $safeToClean = !QuestionnaireVersion::whereKey($versionId)->exists();
                } catch (Throwable) {
                    Log::warning('No se confirmó el estado de una versión. Se conservaron sus imágenes para revisión.');
                }
            }
            if ($safeToClean) {
                foreach ($copies as $path) {
                    $this->images->delete($path);
                }
            }
            throw $error;
        }
    }

    private function validatePublication(Questionnaire $draft, array $questions): void
    {
        if (!filled($draft->title) || $questions === []) {
            throw ValidationException::withMessages(['draft' => 'Completa el título y agrega al menos una pregunta.']);
        }
        foreach ($questions as $index => $question) {
            $number = $index + 1;
            $type = $question['type'];
            $options = $question['options'];
            $settings = $question['settings'];
            $valid = filled($question['text']) && in_array($type, QuestionnaireQuestion::TYPES, true);
            if (in_array($type, ['single_choice', 'multiple_choice', 'dropdown', 'image_choice'], true)) {
                $valid = $valid && count($options) >= 2 && count($options) <= 10;
                foreach ($options as $option) {
                    $valid = $valid && filled($option['text']) && ($type !== 'image_choice' || $option['image'] !== null);
                }
            }
            if ($type === 'linear_scale') {
                $valid = $valid && in_array($settings['min'] ?? 1, [0, 1], true)
                    && in_array($settings['max'] ?? 5, range(2, 10), true);
            }
            if ($type === 'rating') {
                $valid = $valid && in_array($settings['stars'] ?? 5, range(3, 10), true);
            }
            if (!$valid) {
                throw ValidationException::withMessages(['draft' => "La pregunta {$number} está incompleta o tiene una configuración inválida."]);
            }
        }
    }
}
