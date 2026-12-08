<?php

namespace App\Services;

use App\Http\Controllers\EducationalGameController;
use App\Models\EducationalGameAttempt;
use App\Models\EducationalLevelRevision;
use App\Models\ProfessionalTemplate;
use App\Models\ProfessionalConsent;
use App\Models\Questionnaire;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class UniversityDemoUpgrade
{
    public function run(): void
    {
        $this->ensureDemo();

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

    public function runV54(): void
    {
        if (!LearningRewards::available()) {
            throw new RuntimeException('Falta el esquema V5.4 de la demo.');
        }
        $this->run();
        DB::transaction(function (): void {
            $tutor = $this->account('tutor', 'tutor');
            $profile = $tutor->childProfiles()->where('name', 'Aventurera de muestra')->firstOrFail();
            $professional = $this->account('profesional', 'professional')->professionalProfile()->firstOrFail();
            foreach (ActivityCatalog::LEVEL_ONLY as $game) {
                $this->play($tutor, $profile->id, 1, $game);
            }
            $grant = ProfessionalConsent::where('child_profile_id', $profile->id)
                ->where('professional_profile_id', $professional->id)->where('status', 'active')->where('allow_progress', true)->firstOrFail();
            if (!DB::table('educational_conversations')->where('consent_id', $grant->id)->exists()) {
                $thread = DB::table('educational_conversations')->insertGetId([
                    'child_profile_id' => $profile->id, 'professional_profile_id' => $professional->id,
                    'owner_id' => $tutor->id, 'consent_id' => $grant->id, 'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('educational_messages')->insert([
                    'educational_conversation_id' => $thread, 'sender_id' => $professional->user_id,
                    'kind' => 'encouragement', 'body' => \Illuminate\Support\Facades\Crypt::encryptString(
                        'Sugerencia ficticia: dejen que el perfil elija el próximo juego para celebrar la práctica de esta semana.'),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });
    }

    public function runV55(): void
    {
        $this->runV54();
        DB::transaction(function (): void {
            $tutor = $this->account('tutor', 'tutor');
            $profile = $tutor->childProfiles()->where('name', 'Aventurera de muestra')->firstOrFail();
            $this->play($tutor, $profile->id, 2, 'word-search');
        });
    }

    public function runV57(): void
    {
        $this->ensureDemo();
        if (!IllustratedDifferences::configured()) {
            throw new RuntimeException('Instala la configuración privada de las escenas de Diferencias antes de preparar V5.7.');
        }
        if (User::where('email', 'not like', '%@lumina.example')->exists()) {
            throw new RuntimeException('La actualización requiere cuentas ficticias de Lúmina.');
        }
        $this->runV55();
        DB::transaction(function (): void {
            $tutor = $this->account('tutor', 'tutor');
            $student = $this->account('estudiante', 'tutor');
            $controller = app(EducationalGameController::class);
            $boards = app(InteractiveGameBoards::class);
            foreach ([$tutor, $student] as $owner) {
                $profiles = $owner->childProfiles()->whereIn('name',
                    ['Explorador de muestra', 'Aventurera de muestra', 'Perfil juvenil de muestra'])->get(['id']);
                foreach ($profiles as $profile) {
                    $controller->start($this->request($owner, ['game' => 'spot-differences', 'level' => 1]), $profile->id, $boards);
                }
            }
        });
    }

    private function ensureDemo(): void
    {
        $connection = DB::connection();
        $file = realpath(storage_path('app/demo/lumina_demo.sqlite'));
        $test = app()->environment('testing') && $connection->getDatabaseName() === ':memory:';
        $demo = app()->environment('demo') && $file && realpath($connection->getDatabaseName()) === $file;
        if ($connection->getDriverName() !== 'sqlite' || (!$test && !$demo) || !EducationalLevelRevision::available()) {
            throw new RuntimeException('Se necesita la demo SQLite aislada y migrada.');
        }
    }

    private function play(User $tutor, int $profile, int $level, string $game = 'attention-dogs'): void
    {
        if ($tutor->childProfiles()->findOrFail($profile)->activityResults()->where('activity_code', $game)->where('level', $level)
            ->whereNotNull('game_version')->where('completed', true)->exists()) {
            return;
        }
        $controller = app(EducationalGameController::class);
        $controller->start($this->request($tutor, compact('game', 'level')), $profile, app(InteractiveGameBoards::class));
        $run = EducationalGameAttempt::where('child_profile_id', $profile)->where(compact('game', 'level'))->whereNull('finished_at')
            ->whereNull('activity_assignment_id')->latest('id')->firstOrFail();
        foreach (array_slice($run->cards, $run->step, preserve_keys: true) as $step => $card) {
            if ($run->version === InteractiveGames::VERSION) {
                $turn = $card['state']['turn'] ?? 0;
                foreach (self::demonstrationMoves($card) as $action) {
                    $controller->step($this->request($tutor, ['step' => $step, 'turn' => $turn++] + $action), $profile, $run->id);
                }
                continue;
            }
            if ($card['preview'] !== null && !($step === $run->step && $run->ready)) {
                $controller->step($this->request($tutor, ['step' => $step, 'action' => 'ready']), $profile, $run->id);
            }
            $answers = isset($card['hidden_word'])
                ? array_map(fn ($letter) => ['letter' => $letter], $card['hidden_word']['missing'])
                : [['choice' => $card['answer']]];
            foreach ($answers as $answer) {
                $controller->step($this->request($tutor, ['step' => $step, 'action' => 'answer'] + $answer), $profile, $run->id);
            }
        }
    }

    public static function demonstrationMoves(array $card): iterable
    {
        $state = $card['state'] ?? [];
        if (!isset($state['outcome'])) {
            switch ($card['type']) {
                case 'memory':
                    $deck = $card['deck'];
                    $matched = $state['matches'] ?? [];
                    if (($picked = $state['picked'] ?? null) !== null) {
                        $partner = array_values(array_diff(array_keys($deck, $deck[$picked], true), [$picked]))[0];
                        yield ['action' => 'pick', 'cell' => $partner];
                        array_push($matched, $picked, $partner);
                    }
                    foreach (array_unique($deck) as $face) {
                        foreach (array_diff(array_keys($deck, $face, true), $matched) as $cell) {
                            yield ['action' => 'pick', 'cell' => $cell];
                        }
                    }
                    break;
                case 'search':
                    foreach (array_diff_key($card['words'], $state['matches'] ?? []) as $word) {
                        yield ['action' => 'connect', 'start' => $word['path'][0], 'end' => end($word['path'])];
                    }
                    break;
                case 'hunt':
                case 'differences':
                    foreach (array_diff($card['targets'], $state['matches'] ?? []) as $cell) {
                        yield ['action' => 'pick', 'cell' => $cell];
                    }
                    break;
                case 'illustrated-differences':
                    foreach ($card['candidates'] as $index => $candidate) {
                        if ($candidate['change'] !== null && !in_array($candidate['change'], $state['matches'] ?? [], true)) {
                            yield ['action' => 'inspect', 'cell' => $index];
                            yield ['action' => 'identify', 'cell' => $index];
                        }
                    }
                    break;
                case 'guess':
                    foreach (array_diff(array_unique(mb_str_split($card['word'])), $card['visible'], $state['letters'] ?? []) as $letter) {
                        yield ['action' => 'letter', 'letter' => $letter];
                    }
                    break;
                case 'sequence':
                    if (($card['observe'] ?? false) && !($state['observed'] ?? false)) {
                        yield ['action' => 'observe'];
                    }
                    $available = $card['tiles'];
                    foreach ($state['matches'] ?? [] as $cell) {
                        yield ['action' => 'undo'];
                    }
                    foreach ($card['goal'] as $value) {
                        $cell = array_search($value, $available, true);
                        yield ['action' => 'pick', 'cell' => $cell];
                        if ($card['consume'] ?? false) {
                            unset($available[$cell]);
                        }
                    }
                    yield ['action' => 'check'];
                    break;
                case 'text':
                    if (($card['observe'] ?? false) && !($state['observed'] ?? false)) {
                        yield ['action' => 'observe'];
                    }
                    yield ['action' => 'write', 'text' => $card['answers'][0]];
                    break;
            }
        }
        yield ['action' => 'next'];
    }

    private function request(User $user, array $data): Request
    {
        $request = Request::create('/', 'POST', $data);
        $request->setUserResolver(fn () => $user);

        return $request;
    }
}
