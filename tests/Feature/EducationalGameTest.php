<?php

namespace Tests\Feature;

use App\Models\EducationalGameAttempt;
use App\Models\ActivityAssignment;
use App\Models\User;
use App\Services\EducationalLevels;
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
    public function test_every_level_accepts_real_submissions_and_saves_a_result(string $game, int $age): void
    {
        $tutor = User::factory()->create();
        $profile = $tutor->childProfiles()->create(['name' => 'Recorrido ficticio', 'age' => $age]);
        $this->actingAs($tutor);
        foreach (range(1, EducationalLevels::MAX_LEVEL) as $level) {
            // Represent separate play sessions and keep the actual HTTP limits enabled.
            $this->travel(1)->minutes();
            $this->post(route('student.games.start', $profile), compact('game', 'level'))->assertRedirect();
            $run = EducationalGameAttempt::latest('id')->firstOrFail();
            $this->assertSame($level, $run->level);
            $step = route('student.games.step', [$profile, $run]);
            foreach ($run->cards as $index => $card) {
                if ($card['preview'] !== null) {
                    $this->post($step, ['step' => $index, 'action' => 'ready'])->assertRedirect();
                }
                $answers = isset($card['hidden_word'])
                    ? array_map(fn ($letter) => ['letter' => $letter], $card['hidden_word']['missing'])
                    : [['choice' => $card['answer']]];
                foreach ($answers as $answer) {
                    $this->post($step, ['step' => $index, 'action' => 'answer'] + $answer)->assertRedirect();
                }
            }
            $this->assertDatabaseHas('activity_results', ['child_profile_id' => $profile->id, 'activity_code' => $game,
                'level' => $level, 'game_version' => EducationalLevels::VERSION, 'completed' => true]);
        }
        $this->assertDatabaseCount('activity_results', EducationalLevels::MAX_LEVEL);
    }

    public function test_all_900_configurations_have_solvable_cards_with_unique_options(): void
    {
        $engine = new EducationalLevels;
        foreach (array_keys(EducationalLevels::MODES) as $game) {
            foreach (['infantil', 'preadolescente', 'adolescente'] as $stage) {
                foreach (range(1, 50) as $level) {
                    $data = $engine->build($game, $level, $stage, $level);
                    $this->assertGreaterThanOrEqual(4, count($data['cards']));
                    foreach ($data['cards'] as $card) {
                        $this->assertIsInt($card['answer']);
                        $this->assertArrayHasKey($card['answer'], $card['options']);
                        $this->assertSame(array_values(array_unique($card['options'])), $card['options']);
                    }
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
        $this->get($play)->assertOk()->assertDontSee($attempt->cards[0]['prompt']);
        $this->post($step, ['step' => 0, 'action' => 'answer', 'choice' => 0])->assertUnprocessable();
        foreach ($attempt->cards as $index => $card) {
            $this->post($step, ['step' => $index, 'action' => 'ready'])->assertRedirect($play);
            $this->get($play)->assertOk()->assertDontSee($card['preview']);
            $this->post($step, ['step' => $index, 'action' => 'answer', 'choice' => $card['answer']])->assertRedirect($play);
        }
        $this->post($step, ['step' => 3, 'action' => 'answer', 'choice' => 0])->assertRedirect($play);
        $this->assertDatabaseCount('activity_results', 1);
        $this->assertDatabaseHas('activity_results', ['child_profile_id' => $profile->id, 'game_version' => EducationalLevels::VERSION, 'completed' => true, 'correct_answers' => 4]);
        $this->post($start, array_replace($input, ['level' => 2]))->assertRedirect();
    }

    public function test_level_map_lists_all_levels_and_preserves_progress_and_replay_after_login(): void
    {
        $tutor = User::factory()->create();
        $profile = $tutor->childProfiles()->create(['name' => 'Avance de muestra', 'age' => 10]);
        $map = route('student.games.index', $profile);
        $start = route('student.games.start', $profile);
        $this->actingAs($tutor)->get(route('dashboard'))->assertSee($map.'#attention-dogs', false);
        $this->get($map)->assertOk()->assertSee('Nivel 50 · Bloqueado')->assertSee('Nivel 1 · Disponible');
        $this->assertSame(300, substr_count($this->get($map)->getContent(), 'data-level-state='));
        foreach ([1, 2, 3] as $level) {
            $this->post($start, ['game' => 'attention-dogs', 'level' => $level])->assertRedirect();
            $run = EducationalGameAttempt::latest('id')->firstOrFail();
            foreach ($run->cards as $index => $card) {
                $this->post(route('student.games.step', [$profile, $run]), ['step' => $index, 'action' => 'answer', 'choice' => $card['answer']])->assertRedirect();
            }
            $this->get(route('student.games.show', [$profile, $run]))->assertSee('Nivel completado')->assertSee('Jugar nivel '.($level + 1));
        }
        $this->post(route('logout'));
        $this->post(route('login'), ['email' => $tutor->email, 'password' => 'password'])->assertRedirect();
        $this->get($map)->assertOk()->assertSee('Nivel 3 · Completado')->assertSee('Nivel 4 · Disponible');
        $this->post($start, ['game' => 'attention-dogs', 'level' => 1])->assertRedirect();
        $this->assertDatabaseCount('activity_results', 3);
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
}
