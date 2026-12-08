<?php

namespace App\Http\Controllers;

use App\Models\ActivityAssignment;
use App\Models\ChildProfile;
use App\Models\EducationalGameAttempt;
use App\Models\EducationalLevelRevision;
use App\Services\ActivityCatalog;
use App\Services\EducationalLevels;
use App\Services\InteractiveGameBoards;
use App\Services\InteractiveGames;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EducationalGameController extends Controller
{
    public function index(Request $request, int $childProfile): View
    {
        $profile = $this->profile($request, $childProfile);
        $games = ActivityCatalog::ITEMS;
        $settings = ActivityCatalog::settings();
        $completed = $profile->activityResults()->whereNotNull('game_version')->where('completed', true)
            ->select('activity_code', 'level')->distinct()->get()->groupBy('activity_code')->map(fn ($rows) => $rows->pluck('level')->all());
        $next = $completed->map(fn ($levels) => $this->nextLevel($levels));
        $progress = $profile->activityResults()->whereNotNull('game_version')->latest('id')->simplePaginate(12);

        $levelAvailability = EducationalLevelRevision::mapFor($profile->ageGroup());
        $openRuns = EducationalGameAttempt::where('child_profile_id', $profile->id)->whereNull('activity_assignment_id')
            ->whereNull('finished_at')->where('created_at', '>=', now()->subDay())->latest('id')->get(['id', 'game', 'level'])
            ->groupBy('game')->map(fn ($runs) => $runs->unique('level')->pluck('id', 'level'));
        $returnUrl = $request->attributes->has('supervised_profile') ? route('student.supervised')
            : ($profile->autonomous_at ? route('student.own', $profile) : route('dashboard'));

        return view('games.index', compact('profile', 'games', 'settings', 'completed', 'next', 'progress', 'levelAvailability', 'returnUrl', 'openRuns'));
    }

    public function start(Request $request, int $childProfile, InteractiveGameBoards $boards): RedirectResponse
    {
        $profile = $this->profile($request, $childProfile);
        $input = $request->validate([
            'game' => ['required', 'in:'.implode(',', array_keys(EducationalLevels::MODES))],
            'level' => ['required', 'integer', 'min:1', 'max:'.EducationalLevels::MAX_LEVEL],
            'assignment' => ['nullable', 'integer', 'min:1'],
        ]);
        $game = $input['game'];
        $level = (int) $input['level'];
        $attempt = DB::transaction(function () use ($profile, $input, $game, $level, $boards): EducationalGameAttempt {
            $profile = ChildProfile::lockOwned($profile->id, $profile->user_id);
            $assignment = $this->assignment($profile, $input['assignment'] ?? null, $game, $level, true);
            $existing = EducationalGameAttempt::where('child_profile_id', $profile->id)->where('game', $game)->where('level', $level)
                ->where('activity_assignment_id', $assignment?->id)->whereNull('finished_at')->where('created_at', '>=', now()->subDay())->first();
            if ($existing) {
                return $existing;
            }
            if (!$assignment) {
                abort_unless((bool) (ActivityCatalog::settings()->get($game)?->enabled ?? true), 409, 'La actividad está en pausa.');
                $completed = $this->completedLevels($profile, $game);
                abort_if($level > $this->nextLevel($completed) && !in_array($level, $completed, true), 403, 'Completa los niveles anteriores antes de continuar.');
            }
            $stage = $profile->ageGroup();
            $revision = EducationalLevelRevision::latestFor($game, $stage, $level);
            abort_if($revision && !$revision->enabled, 409, 'Este nivel está en pausa.');
            $cards = $revision?->cards ? $boards->fromRevision($revision->cards)
                : $boards->build($game, $level, $stage, random_int(0, 2147483647), $revision?->questions, $revision?->options);

            $attempt = new EducationalGameAttempt;
            $attempt->forceFill([
                'child_profile_id' => $profile->id, 'activity_assignment_id' => $assignment?->id,
                'game' => $game, 'level' => $level, 'stage' => $stage, 'version' => InteractiveGames::VERSION,
                'cards' => $cards,
            ]);
            if ($revision) {
                $attempt->levelRevision()->associate($revision);
            }
            $attempt->save();

            return $attempt;
        });

        return redirect()->route('student.games.show', [$profile, $attempt]);
    }

    public function show(Request $request, int $childProfile, int $attempt): View
    {
        $profile = $this->profile($request, $childProfile);
        $run = $this->run($profile, $attempt);
        if (!$run->finished_at) {
            $this->assignment($profile, $run->activity_assignment_id, $run->game, $run->level);
        }
        $interactive = $run->version === InteractiveGames::VERSION;
        $card = $interactive ? null : ($run->cards[$run->step] ?? null);
        $round = $interactive ? InteractiveGames::publicRound($run) : null;
        $result = $run->finished_at ? $profile->activityResults()->find($run->activity_result_id) : null;
        $mode = $interactive ? InteractiveGameBoards::mode($run->game, $run->level)
            : EducationalLevels::mode($run->game, $run->level, $run->version);
        $revision = $run->educational_level_revision_id ? $run->levelRevision : null;
        $passing = $revision?->passing ?? 75;
        $instructions = $revision?->instructions;
        $nextLevel = null;
        $catalogEnabled = (bool) (ActivityCatalog::settings()->get($run->game)?->enabled ?? true);
        $availability = $result ? (EducationalLevelRevision::mapFor($profile->ageGroup())[$run->game] ?? []) : [];
        $freePlay = $result && $catalogEnabled && ($availability[$run->level] ?? true);
        if ($catalogEnabled && $result?->completed) {
            $next = $this->nextLevel($this->completedLevels($profile, $run->game));
            $nextLevel = $next <= EducationalLevels::MAX_LEVEL && ($availability[$next] ?? true) ? $next : null;
        }
        $retryAssignment = $run->activity_assignment_id && !$result?->completed && ($availability[$run->level] ?? true);

        return view('games.play', compact('profile', 'run', 'card', 'round', 'result', 'mode', 'nextLevel', 'freePlay', 'retryAssignment', 'passing', 'instructions'));
    }

    public function step(Request $request, int $childProfile, int $attempt): RedirectResponse|JsonResponse
    {
        $profile = $this->profile($request, $childProfile);
        $input = $request->validate(['step' => ['required', 'integer', 'min:0'],
            'action' => ['required', 'in:ready,hint,answer,pick,connect,letter,observe,undo,check,write,skip,next,locate,inspect,identify'],
            'turn' => ['nullable', 'integer', 'min:0'], 'choice' => ['nullable', 'integer', 'min:0'],
            'cell' => ['nullable', 'integer', 'min:0', 'max:255'], 'start' => ['nullable', 'integer', 'min:0', 'max:255'],
            'end' => ['nullable', 'integer', 'min:0', 'max:255'], 'text' => ['nullable', 'string', 'max:180'],
            'scene' => ['nullable', 'in:a,b'], 'x' => ['nullable', 'numeric', 'between:0,1'], 'y' => ['nullable', 'numeric', 'between:0,1'],
            'letter' => ['nullable', 'regex:/^\p{L}$/u']]);
        $run = DB::transaction(function () use ($profile, $attempt, $input): EducationalGameAttempt {
            $profile = ChildProfile::lockOwned($profile->id, $profile->user_id);
            $run = $this->run($profile, $attempt, true);
            if ($run->finished_at) {
                return $run;
            }
            abort_if((int) $input['step'] !== $run->step, 409, 'La actividad avanzó en otra pestaña.');
            $assignment = $this->assignment($profile, $run->activity_assignment_id, $run->game, $run->level, true);
            $patch = $run->version === InteractiveGames::VERSION ? InteractiveGames::patch($run, $input)
                : match ($input['action']) {
                'ready' => ['ready' => true],
                'hint' => ['hinted' => true, 'hints' => $run->hints + (int) !$run->hinted],
                'answer' => $this->answer($run, $run->cards[$run->step], $input),
                default => abort(422),
            };
            $run->forceFill($patch);
            if ($run->step === count($run->cards)) {
                $this->finish($profile, $run, $assignment);
            }
            $run->save();

            return $run;
        });

        $url = route('student.games.show', [$profile, $attempt]);
        if ($request->expectsJson() && $run->version === InteractiveGames::VERSION) {
            return response()->json(['round' => InteractiveGames::publicRound($run, true), 'redirect' => $run->finished_at ? $url : null]);
        }

        return redirect()->to($url);
    }

    private function answer(EducationalGameAttempt $run, array $card, array $input): array
    {
        abort_if($card['preview'] !== null && !$run->ready, 422);
        if (isset($card['hidden_word'])) {
            abort_unless(isset($input['letter']), 422);
            $letter = mb_strtoupper($input['letter']);
            $round = $card['hidden_word'];
            $round['guesses'] = array_values(array_unique([...$round['guesses'], $letter]));
            $correct = !array_diff($round['missing'], $round['guesses']);
            $wrong = count(array_diff($round['guesses'], $round['letters']));
            if (!$correct && $wrong < $round['limit']) {
                $cards = $run->cards;
                $cards[$run->step]['hidden_word'] = $round;

                return ['cards' => $cards];
            }
        } elseif ($card['write_letter'] ?? false) {
            abort_unless(isset($input['letter']), 422);
            $correct = mb_strtoupper($input['letter']) === $card['options'][$card['answer']];
        } else {
            abort_unless(isset($input['choice']) && array_key_exists((int) $input['choice'], $card['options']), 422);
            $correct = (int) $input['choice'] === $card['answer'];
        }

        return ['step' => $run->step + 1, 'correct' => $run->correct + (int) $correct, 'ready' => false, 'hinted' => false];
    }

    private function nextLevel(array $completed): int
    {
        $known = array_fill_keys($completed, true);
        for ($level = 1; $level <= EducationalLevels::MAX_LEVEL && isset($known[$level]); $level++) {
            // Only consecutive levels unlock free play.
        }

        return $level;
    }

    private function completedLevels(ChildProfile $profile, string $game): array
    {
        return $profile->activityResults()->where('activity_code', $game)->whereNotNull('game_version')
            ->where('completed', true)->distinct()->pluck('level')->map(fn ($level) => (int) $level)->all();
    }

    private function finish(ChildProfile $profile, EducationalGameAttempt $run, ?ActivityAssignment $assignment): void
    {
        $passing = $run->educational_level_revision_id ? $run->levelRevision->passing : 75;
        $completed = $run->correct * 100 >= $run->step * $passing;
        $errors = $run->version === InteractiveGames::VERSION ? InteractiveGames::errors($run) : $run->step - $run->correct;
        $result = $profile->activityResults()->create([
            'activity_code' => $run->game, 'correct_answers' => $run->correct, 'errors' => $errors,
            'attempts' => $run->correct + $errors, 'duration_seconds' => max(1, min(86400, (int) $run->created_at->diffInSeconds(now()))),
            'level' => $run->level, 'completed' => $completed, 'game_version' => $run->version, 'hints_used' => $run->hints,
        ]);
        $run->forceFill(['finished_at' => now(), 'activity_result_id' => $result->id]);
        $rewards = \App\Services\LearningRewards::class;
        if ($completed) {
            $rewards::recognizeLevel($profile->id, $run->game, $run->level);
        }
        if ($completed && $assignment) {
            $assignment->update(['activity_result_id' => $result->id, 'completed_at' => now()]);
            $rewards::earn($profile->id, 'task:'.$assignment->id, 2);
        }
    }

    private function profile(Request $request, int $id): ChildProfile
    {
        abort_unless($request->user()->isTutor() && EducationalGameAttempt::available(), 404);

        return $request->user()->childProfiles()->findOrFail($id);
    }

    private function run(ChildProfile $profile, int $attempt, bool $lock = false): EducationalGameAttempt
    {
        $query = EducationalGameAttempt::where('child_profile_id', $profile->id);
        $run = ($lock ? $query->lockForUpdate() : $query)->findOrFail($attempt);
        abort_if(!$run->finished_at && $run->created_at->lt(now()->subDay()), 410, 'Este intento ha caducado. Inicia otro desde el catálogo.');

        return $run;
    }

    private function assignment(ChildProfile $profile, ?int $id, string $game, int $level, bool $lock = false): ?ActivityAssignment
    {
        if (!$id) {
            return null;
        }
        $query = ActivityAssignment::where('child_profile_id', $profile->id)->where('activity_code', $game)
            ->where('target_level', $level)->whereNull('withdrawn_at')->whereNull('completed_at');
        $assignment = $query->findOrFail($id);
        ActivityAssignment::ensureConsent($assignment->professional_profile_id, $profile->id, $lock);

        return $lock ? $query->lockForUpdate()->findOrFail($id) : $assignment;
    }
}
