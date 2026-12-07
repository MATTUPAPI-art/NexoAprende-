<?php

namespace Tests\Feature;

use App\Models\EducationalGameAttempt;
use App\Models\ActivityAssignment;
use App\Models\User;
use App\Services\EducationalLevels;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EducationalGameTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_450_configurations_have_solvable_cards_with_unique_options(): void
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
        $this->assertDatabaseHas('activity_results', ['child_profile_id' => $profile->id, 'game_version' => 1, 'completed' => true, 'correct_answers' => 4]);
        $this->post($start, array_replace($input, ['level' => 2]))->assertRedirect();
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
