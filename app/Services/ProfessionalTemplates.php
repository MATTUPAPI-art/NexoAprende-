<?php

namespace App\Services;

use App\Models\ProfessionalProfile;
use App\Models\ProfessionalTemplate;
use App\Models\Questionnaire;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProfessionalTemplates
{
    public function __construct(private QuestionnairePublishing $publishing, private QuestionnaireImageService $images) {}

    public function publish(ProfessionalProfile $author, int $id, string $revision, bool $shareImages): ProfessionalTemplate
    {
        return $this->withNewFiles(function (array &$files) use ($author, $id, $revision, $shareImages) {
            abort_unless($author->newQuery()->whereKey($author)->where('verified', true)->lockForUpdate()->first(), 403);
            $draft = $author->questionnaires()->findOrFail($id)->lockForMutation()->load('questions.options');
            abort_unless(hash_equals($this->publishing->fingerprint($draft), $revision), 409, 'El borrador cambió. Revísalo antes de compartir.');
            if ($draft->assignments()->exists() || $draft->questions->isEmpty()) {
                throw ValidationException::withMessages(['template' => 'Comparte un borrador educativo con preguntas y sin asignaciones previas.']);
            }
            abort_if(ProfessionalTemplate::where('questionnaire_id', $id)->whereNull('withdrawn_at')->exists(), 409, 'Ya hay una plantilla activa para este borrador.');
            $snapshot = $this->publishing->snapshot($draft);
            $content = $snapshot['content'];
            $this->assertAnonymous($content);
            $assets = [];
            foreach ($content['questions'] as &$question) {
                unset($question['id']);
                $question['image'] = $this->share($question['image'], $snapshot['paths'], $assets, $files, $shareImages);
                foreach ($question['options'] as &$option) {
                    unset($option['id']);
                    $option['image'] = $this->share($option['image'], $snapshot['paths'], $assets, $files, $shareImages);
                }
                unset($option);
            }
            unset($question);

            $template = new ProfessionalTemplate;
            $template->forceFill(['professional_profile_id' => $author->id, 'questionnaire_id' => $draft->id,
                'title' => $draft->title, 'content' => $content, 'assets' => $assets])->save();

            return $template;
        });
    }

    public function duplicate(ProfessionalProfile $recipient, int $id): Questionnaire
    {
        return $this->withNewFiles(function (array &$files) use ($recipient, $id) {
            $template = $this->visible()->lockForUpdate()->findOrFail($id);
            $content = $template->content;
            $draft = $recipient->questionnaires()->create(['title' => $content['title'], 'description' => $content['description'],
                'instructions' => $content['instructions'], 'visibility' => Questionnaire::VISIBILITY_PRIVATE, 'is_active' => false]);
            foreach ($content['questions'] as $source) {
                $question = $draft->questions()->create(['question_text' => $source['text'], 'question_type' => $source['type'],
                    'is_required' => $source['required'], 'position' => $source['position'], 'settings' => $source['settings'],
                    'image_path' => $this->copy($template->assets[$source['image']] ?? null, $files)]);
                foreach ($source['options'] as $option) {
                    $question->options()->create(['option_text' => $option['text'], 'position' => $option['position'],
                        'image_path' => $this->copy($template->assets[$option['image']] ?? null, $files)]);
                }
            }

            return $draft;
        });
    }

    public function visible(): \Illuminate\Database\Eloquent\Builder
    {
        return ProfessionalTemplate::whereNull('withdrawn_at')->whereHas('author', fn ($query) => $query->where('verified', true)
            ->whereHas('user', fn ($account) => $account->whereNull('suspended_at')->where('role', 'professional')));
    }

    private function share(?string $key, array $paths, array &$assets, array &$files, bool $allowed): ?string
    {
        if (!$allowed || $key === null) {
            return null;
        }
        $alias = 'file-'.(count($assets) + 1);
        $assets[$alias] = $this->copy($paths[$key], $files);

        return $alias;
    }

    private function copy(?string $path, array &$files): ?string
    {
        $copy = $this->images->copyIndependent($path);
        if ($copy !== null) {
            $files[] = $copy;
        }

        return $copy;
    }

    private function assertAnonymous(array $content): void
    {
        array_walk_recursive($content, function ($value): void {
            if (is_string($value) && preg_match('/[\w.+-]+@[\w.-]+\.[a-z]{2,}|\b(?:\d[ .-]*){7,}\b|https?:\/\/|\b(?:nombre completo|número de identidad|domicilio|historial clínico)\b/iu', $value)) {
                throw ValidationException::withMessages(['template' => 'Elimina enlaces, identificadores y datos personales antes de publicar.']);
            }
        });
    }

    private function withNewFiles(callable $action): mixed
    {
        $files = [];
        try {
            return DB::transaction(function () use ($action, &$files) { return $action($files); });
        } catch (Throwable $failure) {
            foreach ($files as $path) {
                $this->images->delete($path);
            }
            throw $failure;
        }
    }
}
