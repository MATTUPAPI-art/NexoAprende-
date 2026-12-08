<?php

namespace App\Services;

use App\Http\Controllers\EducationalGameController;
use App\Models\EducationalGameAttempt;
use App\Models\EducationalLevelRevision;
use App\Models\ProfessionalTemplate;
use App\Models\Questionnaire;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class UniversityDemoUpgrade
{
    public function run(): void
    {
        $connection = DB::connection();
        $file = realpath(storage_path('app/demo/lumina_demo.sqlite'));
        $test = app()->environment('testing') && $connection->getDatabaseName() === ':memory:';
        $demo = app()->environment('demo') && $file && realpath($connection->getDatabaseName()) === $file;
        if ($connection->getDriverName() !== 'sqlite' || (!$test && !$demo) || !EducationalLevelRevision::available()) {
            throw new RuntimeException('Se necesita la demo SQLite aislada y migrada.');
        }

        DB::transaction(function (): void {
            $tutor = $this->account('tutor', 'tutor');
            $professional = $this->account('profesional', 'professional')->professionalProfile()->firstOrFail();
            $admin = $this->account('administracion', 'admin');
            $adult = $this->account('estudiante', 'tutor');
            $profile = $tutor->childProfiles()->where('name', 'Aventurera de muestra')->firstOrFail();
            if (!$professional->verified) {
                $professional->forceFill(['verified' => true, 'verification_requested_at' => null, 'verification_reviewed_at' => now()])->save();
            }

            $publishing = app(QuestionnairePublishing::class);
            $draft = $professional->questionnaires()->firstOrCreate(['title' => 'Plantilla de demostración · Estrategias de lectura']);
            $draft->questions()->firstOrCreate(['position' => 1], ['question_text' => '¿Cómo resumirías el relato en una frase?', 'question_type' => 'written', 'is_required' => true]);
            if (!ProfessionalTemplate::where('questionnaire_id', $draft->id)->exists()) {
                app(ProfessionalTemplates::class)->publish($professional, $draft->id, $publishing->fingerprint($draft->fresh()->load('questions.options')), false);
            }

            $assigned = $professional->questionnaires()->firstOrCreate(['title' => 'Demostración · Reflexión de lectura'],
                ['visibility' => Questionnaire::VISIBILITY_ASSIGNED, 'is_active' => true]);
            $assigned->questions()->firstOrCreate(['position' => 1], ['question_text' => 'Explica qué parte de la historia te ayudó a entenderla.', 'question_type' => 'written', 'is_required' => true]);
            if (!$assigned->assignments()->where('child_profile_id', $profile->id)->exists()) {
                $assigned = $assigned->fresh()->load('questions.options');
                [$version] = $publishing->publish($assigned, $professional->user_id, $assigned->draftManifest(), $assigned->publicationRevision($assigned->latestPublication()));
                $assigned->assignments()->create(['child_profile_id' => $profile->id, 'questionnaire_version_id' => $version->id, 'assigned_at' => now()]);
            }

            $key = ['game' => 'attention-dogs', 'level' => 1, 'stage' => $profile->ageGroup()];
            if (!EducationalLevelRevision::where($key)->exists()) {
                (new EducationalLevelRevision)->forceFill($key + ['enabled' => true, 'questions' => 4, 'options' => 4, 'passing' => 75,
                    'instructions' => 'Busca el objeto mostrado. Puedes pedir una pista.', 'created_by' => $admin->id])->save();
            }
            $this->play($tutor, $profile->id, 1);
            $this->play($tutor, $profile->id, 2);

            $eligible = $tutor->childProfiles()->where('name', 'Perfil juvenil de muestra')->where('age', 18)->first();
            if ($eligible && !DB::table('student_autonomy_transfers')->where('child_profile_id', $eligible->id)->exists()) {
                $autonomy = app(StudentAutonomy::class);
                $autonomy->offer($eligible->id, $adult->id);
                $offer = DB::table('student_autonomy_transfers')->where('child_profile_id', $eligible->id)->value('id');
                $autonomy->decide($tutor, $offer, 'confirm');
                $autonomy->decide($adult, $offer, 'accept');
            }
            app(EducationalInbox::class)->sync($tutor);
            app(EducationalInbox::class)->sync($professional->user);
        });
    }

    private function account(string $name, string $role): User
    {
        return User::where('email', $name.'@lumina.example')->where('role', $role)->firstOrFail();
    }

    private function play(User $tutor, int $profile, int $level): void
    {
        $game = 'attention-dogs';
        if ($tutor->childProfiles()->findOrFail($profile)->activityResults()->where('activity_code', $game)->where('level', $level)
            ->whereNotNull('game_version')->where('completed', true)->exists()) {
            return;
        }
        $controller = app(EducationalGameController::class);
        $controller->start($this->request($tutor, compact('game', 'level')), $profile, app(EducationalLevels::class));
        $run = EducationalGameAttempt::where('child_profile_id', $profile)->where(compact('game', 'level'))->whereNull('finished_at')
            ->whereNull('activity_assignment_id')->latest('id')->firstOrFail();
        foreach (array_slice($run->cards, $run->step, preserve_keys: true) as $step => $card) {
            if ($card['preview'] !== null && !($step === $run->step && $run->ready)) {
                $controller->step($this->request($tutor, ['step' => $step, 'action' => 'ready']), $profile, $run->id);
            }
            $controller->step($this->request($tutor, ['step' => $step, 'action' => 'answer', 'choice' => $card['answer']]), $profile, $run->id);
        }
    }

    private function request(User $user, array $data): Request
    {
        $request = Request::create('/', 'POST', $data);
        $request->setUserResolver(fn () => $user);

        return $request;
    }
}
