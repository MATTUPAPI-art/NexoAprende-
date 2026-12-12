<?php

namespace Tests\Feature;

use App\Models\EducationalGameAttempt;
use App\Models\ActivityAssignment;
use App\Models\User;
use App\Services\EducationalLevels;
use App\Services\InteractiveGameBoards;
use App\Services\InteractiveGames;
use App\Services\LearningRewards;
use App\Services\UniversityDemoUpgrade;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EducationalGameTest extends TestCase
{
    use RefreshDatabase;

    public static function stagesAndActivities(): iterable
    {
        foreach (array_keys(EducationalLevels::MODES) as $game) {
            foreach ([7, 11, 16] as $age) {
                yield "$game · $age" => [$game, $age];
            }
        }
    }

    #[DataProvider('stagesAndActivities')]
    public function test_each_game_and_stage_accept_real_submissions_and_save_a_result(string $game, int $age): void
    {
        $tutor = User::factory()->create();
        $profile = $tutor->childProfiles()->create(['name' => 'Recorrido ficticio', 'age' => $age]);
        $this->actingAs($tutor);
        $this->post(route('student.games.start', $profile), ['game' => $game, 'level' => 1])->assertRedirect();
        $run = EducationalGameAttempt::latest('id')->firstOrFail();
        $this->solve($run);
        $this->assertDatabaseHas('activity_results', ['child_profile_id' => $profile->id, 'activity_code' => $game,
            'level' => 1, 'game_version' => InteractiveGames::VERSION, 'completed' => true]);
    }

    public function test_all_900_interactive_configurations_are_solvable(): void
    {
        $engine = new InteractiveGameBoards;
        foreach (array_keys(EducationalLevels::MODES) as $game) {
            foreach (['infantil', 'preadolescente', 'adolescente'] as $stage) {
                foreach (range(1, 50) as $level) {
                    $cards = $engine->build($game, $level, $stage, $level);
                    $run = (new EducationalGameAttempt)->forceFill(['cards' => $cards, 'step' => 0, 'correct' => 0, 'hints' => 0]);
                    foreach ($cards as $index => $card) {
                        $turn = 0;
                        foreach (UniversityDemoUpgrade::demonstrationMoves($card) as $action) {
                            $run->forceFill(InteractiveGames::patch($run, ['step' => $index, 'turn' => $turn++] + $action));
                        }
                    }
                    $this->assertSame(count($cards), $run->correct, "$game/$level/$stage");
                }
            }
        }
    }

    public function test_supervised_game_grades_answers_and_does_not_duplicate_results(): void
    {
        $tutor = User::factory()->create();
        $profile = $tutor->childProfiles()->create(['name' => 'Perfil ficticio A', 'age' => 9]);
        $other = $tutor->childProfiles()->create(['name' => 'Perfil ficticio B', 'age' => 9]);
        $this->actingAs($tutor)->post(route('student.start', $profile));
        $this->get(route('student.games.index', $other))->assertForbidden();
        $start = route('student.games.start', $profile);
        $input = ['game' => 'memory-pairs', 'level' => 1];
        $this->post($start, array_replace($input, ['level' => 2]))->assertForbidden();
        $this->post($start, $input)->assertRedirect();
        $attempt = EducationalGameAttempt::firstOrFail();
        $play = route('student.games.show', [$profile, $attempt]);
        $step = route('student.games.step', [$profile, $attempt]);
        $this->post($start, $input)->assertRedirect($play);
        $deck = $attempt->cards[0]['deck'];
        $otherCell = array_search(true, array_map(fn ($item) => $item !== $deck[0], $deck), true);
        $this->get($play)->assertOk()->assertDontSee('"deck"', false)->assertViewHas('round',
            fn ($round) => $round['faces'] === array_fill(0, count($deck), null));
        $this->postJson($step, ['step' => 0, 'turn' => 0, 'action' => 'pick', 'cell' => 0])->assertOk()
            ->assertJsonPath('round.faces.0', $deck[0])->assertJsonPath('round.faces.'.$otherCell, null);
        $this->postJson($step, ['step' => 0, 'turn' => 0, 'action' => 'pick', 'cell' => $otherCell])->assertConflict();
        $this->assertSame(0, InteractiveGames::publicRound($attempt->fresh())['picked']);
        $this->postJson($step, ['step' => 0, 'turn' => 1, 'action' => 'pick', 'cell' => $otherCell])->assertOk()
            ->assertJsonPath('round.mistakes', 1)->assertJsonPath('round.faces.'.$otherCell, $deck[$otherCell]);
        $this->assertNull(InteractiveGames::publicRound($attempt->fresh())['faces'][$otherCell]);
        $this->solve($attempt->fresh());
        $this->postJson($step, ['step' => 0, 'turn' => 0, 'action' => 'next'])->assertOk()->assertJsonPath('round', null);
        $this->assertDatabaseCount('activity_results', 1);
        $this->assertDatabaseHas('activity_results', ['child_profile_id' => $profile->id, 'game_version' => InteractiveGames::VERSION,
            'completed' => true, 'correct_answers' => 2, 'errors' => 1, 'attempts' => 3]);
        $this->assertSame(3, LearningRewards::summary($profile->id)['earned']);
        $this->post($start, array_replace($input, ['level' => 2]))->assertRedirect();
    }

    public function test_level_map_lists_all_levels_and_preserves_progress_and_replay_after_login(): void
    {
        $tutor = User::factory()->create();
        $profile = $tutor->childProfiles()->create(['name' => 'Avance de muestra', 'age' => 10]);
        $map = route('student.games.index', $profile);
        $start = route('student.games.start', $profile);
        $this->actingAs($tutor)->get(route('dashboard'))->assertSee(route('student.start', $profile), false)
            ->assertDontSee($map.'#attention-dogs', false);
        $this->post(route('student.start', $profile))->assertRedirect(route('student.supervised'));
        $this->get(route('student.supervised'))->assertSee($map.'#attention-dogs', false);
        $this->post(route('student.leave'), ['password' => 'password'])->assertRedirect(route('dashboard'));
        $this->get($map)->assertOk()->assertSee('Nivel 50 · Bloqueado')->assertSee('Nivel 1 · Disponible');
        $this->assertSame(300, substr_count($this->get($map)->getContent(), 'data-level-state='));
        foreach ([1, 2, 3] as $level) {
            $this->post($start, ['game' => 'attention-dogs', 'level' => $level])->assertRedirect();
            $run = EducationalGameAttempt::latest('id')->firstOrFail();
            $this->solve($run);
            $this->get(route('student.games.show', [$profile, $run]))->assertSee('Nivel completado')->assertSee('Jugar nivel '.($level + 1));
        }
        $this->post(route('logout'));
        $this->post(route('login'), ['email' => $tutor->email, 'password' => 'password'])->assertRedirect();
        $this->get($map)->assertOk()->assertSee('Nivel 3 · Completado')->assertSee('Nivel 4 · Disponible');
        $this->post($start, ['game' => 'attention-dogs', 'level' => 1])->assertRedirect();
        $this->solve(EducationalGameAttempt::latest('id')->firstOrFail());
        $this->assertDatabaseCount('activity_results', 4);
        $this->assertSame(9, LearningRewards::summary($profile->id)['earned']);
    }

    private function solve(EducationalGameAttempt $run): void
    {
        foreach (array_slice($run->cards, $run->step, preserve_keys: true) as $index => $card) {
            $turn = $card['state']['turn'] ?? 0;
            foreach (UniversityDemoUpgrade::demonstrationMoves($card) as $move) {
                $this->postJson(route('student.games.step', [$run->child_profile_id, $run]), ['step' => $index, 'turn' => $turn++] + $move)->assertOk();
            }
        }
    }

    public function test_student_dashboard_resumes_an_open_free_attempt_for_the_active_profile(): void
    {
        $tutor = User::factory()->tutor()->create();
        $profile = $tutor->childProfiles()->create(['name' => 'Perfil ficticio', 'age' => 10]);
        $sibling = $tutor->childProfiles()->create(['name' => 'Otro perfil ficticio', 'age' => 10]);
        $this->actingAs($tutor)->post(route('student.games.start', $sibling), ['game' => 'memory-pairs', 'level' => 1])->assertRedirect();
        $this->post(route('student.games.start', $profile), ['game' => 'attention-dogs', 'level' => 1])->assertRedirect();
        $run = EducationalGameAttempt::where('child_profile_id', $profile->id)->sole();
        $this->post(route('student.start', $profile))->assertRedirect();
        $this->get(route('student.supervised'))->assertOk()->assertSee('Retomar partida')
            ->assertSee(route('student.games.show', [$profile, $run]));
        $this->travel(25)->hours();
        $this->get(route('student.supervised'))->assertOk()->assertDontSee('Retomar partida');
    }

    public function test_level_assignment_requires_its_engine_and_revocation_blocks_open_attempts(): void
    {
        $tutor = User::factory()->create();
        $profile = $tutor->childProfiles()->create(['name' => 'Perfil ficticio', 'age' => 14]);
        $professional = User::factory()->create(['role' => 'professional'])->professionalProfile()->create([
            'specialty' => 'Educación', 'license_number' => 'FICTICIA-501',
        ]);
        $profile->professionals()->attach($professional->id);
        $assignment = ActivityAssignment::create(['child_profile_id' => $profile->id, 'professional_profile_id' => $professional->id,
            'activity_code' => 'attention-dogs', 'target_level' => 50]);
        $this->actingAs($tutor)->postJson(route('activity-results.store'), [
            'child_profile_id' => $profile->id, 'activity_assignment_id' => $assignment->id, 'activity_code' => 'attention-dogs',
            'correct_answers' => 6, 'errors' => 0, 'duration_seconds' => 20, 'level' => 1,
        ])->assertUnprocessable();
        $this->post(route('student.games.start', $profile), ['game' => 'attention-dogs', 'level' => 50, 'assignment' => $assignment->id])->assertRedirect();
        $attempt = EducationalGameAttempt::firstOrFail();
        $profile->professionals()->detach($professional->id);
        $this->get(route('student.games.show', [$profile, $attempt]))->assertNotFound();
        $this->post(route('student.games.step', [$profile, $attempt]), ['step' => 0, 'action' => 'answer', 'choice' => 0])->assertNotFound();
        $this->assertDatabaseCount('activity_results', 0);
    }

    public function test_resume_and_finish_a_legacy_snapshot_in_its_original_version(): void
    {
        $tutor = User::factory()->create();
        $profile = $tutor->childProfiles()->create(['name' => 'Historial ficticio', 'age' => 10]);
        $game = 'memory-pairs';
        $cards = (new EducationalLevels)->build($game, 1, $profile->ageGroup(), 11)['cards'];
        $run = (new EducationalGameAttempt)->forceFill(['child_profile_id' => $profile->id, 'game' => $game,
            'level' => 1, 'stage' => $profile->ageGroup(), 'version' => EducationalLevels::VERSION, 'cards' => $cards]);
        $run->save();
        $step = route('student.games.step', [$profile, $run]);
        $play = route('student.games.show', [$profile, $run]);
        $this->actingAs($tutor)->post(route('student.games.start', $profile), ['game' => $game, 'level' => 1])->assertRedirect($play);
        $this->get($play)->assertOk()->assertViewHas('round', null);
        foreach ($cards as $index => $card) {
            $this->post($step, ['step' => $index, 'action' => 'ready'])->assertRedirect($play);
            $this->post($step, ['step' => $index, 'action' => 'answer', 'choice' => $card['answer']])->assertRedirect($play);
        }
        $this->assertDatabaseHas('activity_results', ['child_profile_id' => $profile->id,
            'game_version' => EducationalLevels::VERSION, 'completed' => true, 'correct_answers' => 4]);
        $this->assertSame($cards, $run->fresh()->cards);
    }
}
