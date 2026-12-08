<?php

namespace Tests\Feature;

use App\Models\EducationalGameAttempt;
use App\Models\User;
use App\Services\LearningRewards;
use App\Services\UniversityDemoUpgrade;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class IllustratedDifferencesTest extends TestCase
{
    use RefreshDatabase;

    public static function pairs(): iterable
    {
        yield 'bosque' => [7, 'forest', 2];
        yield 'laboratorio' => [11, 'laboratory', 3];
        yield 'ciudad' => [16, 'city', 4];
    }

    #[DataProvider('pairs')]
    public function test_each_scene_persists_coordinate_and_text_selections_without_exposing_solutions(int $age, string $pair, int $total): void
    {
        if (!\App\Services\IllustratedDifferences::configured()) {
            $this->markTestSkipped('La configuración de las escenas se provisiona fuera del repositorio público.');
        }
        $tutor = User::factory()->create();
        $profile = $tutor->childProfiles()->create(['name' => 'Perfil ficticio', 'age' => $age]);
        $url = route('student.games.start', $profile);
        $this->actingAs($tutor)->post($url, ['game' => 'spot-differences', 'level' => 2])->assertForbidden();
        $this->post($url, ['game' => 'spot-differences', 'level' => 1])->assertRedirect();
        $run = EducationalGameAttempt::firstOrFail();
        [$board, $following] = $run->cards;
        $this->assertSame('differences', $following['type']);
        $this->assertCount($total, $board['changes']);
        $play = route('student.games.show', [$profile, $run]);
        $post = route('student.games.step', [$profile, $run]);
        $this->get($play)->assertOk()->assertSee("/{$pair}-a.webp", false)
            ->assertDontSee('polygon_a', false)->assertDontSee('color_only', false)->assertDontSee('alternative_comparison', false)
            ->assertViewHas('round', function ($round) use ($total, $board) {
                return $round['targetCount'] === $total && $round['comparison'] === null && $round['markers'] === []
                    && count($round['candidates']) > $total && !isset($round['changes'])
                    && array_keys($round['candidates'][0]) === ['name', 'found']
                    && $round['images']['b'] === asset($board['images']['b']);
            });

        $turn = 0;
        $send = fn ($turn, $input) => $this->postJson($post, ['step' => 0, 'turn' => $turn] + $input);
        $send($turn++, ['action' => 'hint'])->assertOk()->assertJsonPath('round.hint', $board['hint']);
        $send($turn++, ['action' => 'hint'])->assertOk();
        $this->assertSame(1, $run->fresh()->hints);

        $band = $board['content']['x'] > 0 ? ['x' => .05, 'y' => .5] : ['x' => .5, 'y' => .05];
        $send($turn++, ['action' => 'locate', 'scene' => 'a'] + $band)->assertOk()->assertJsonPath('round.mistakes', 0);
        $polygon = $board['changes'][0]['polygon_b'];
        $hit = ['action' => 'locate', 'scene' => 'b', 'x' => array_sum(array_column($polygon, 0)) / count($polygon),
            'y' => array_sum(array_column($polygon, 1)) / count($polygon)];
        $send($turn++, $hit)->assertOk()->assertJsonPath('round.foundCount', 1)->assertJsonCount(1, 'round.markers');
        $send($turn++, $hit)->assertOk()->assertJsonPath('round.foundCount', 1)->assertJsonPath('round.mistakes', 0);
        $this->get($play)->assertViewHas('round', fn ($round) => $round['foundCount'] === 1 && count($round['markers']) === 1);

        $distractor = array_search(null, array_column($board['candidates'], 'change'), true);
        $send($turn, ['action' => 'identify', 'cell' => $distractor])->assertUnprocessable();
        $send($turn++, ['action' => 'inspect', 'cell' => $distractor])->assertOk()->assertJsonPath('round.comparison.a', $board['candidates'][$distractor]['comparison']['b']);
        $send($turn++, ['action' => 'identify', 'cell' => $distractor])->assertOk()->assertJsonPath('round.mistakes', 1);
        foreach (UniversityDemoUpgrade::demonstrationMoves($run->fresh()->cards[0]) as $move) {
            $send($turn++, $move)->assertOk();
        }
        $this->finish($run->fresh());
        $this->assertDatabaseHas('activity_results', ['child_profile_id' => $profile->id, 'completed' => true,
            'level' => 1, 'hints_used' => 1, 'errors' => 1]);
        $this->assertSame(3, LearningRewards::summary($profile->id)['earned']);
        $this->post($url, ['game' => 'spot-differences', 'level' => 2])->assertRedirect();
        $this->assertSame('differences', EducationalGameAttempt::latest('id')->firstOrFail()->cards[0]['type']);
        $this->post($url, ['game' => 'spot-differences', 'level' => 1])->assertRedirect();
        $this->finish(EducationalGameAttempt::latest('id')->firstOrFail());
        $this->assertSame(3, LearningRewards::summary($profile->id)['earned']);
    }

    private function finish(EducationalGameAttempt $run): void
    {
        foreach (array_slice($run->cards, $run->step, preserve_keys: true) as $step => $round) {
            $turn = $round['state']['turn'] ?? 0;
            foreach (UniversityDemoUpgrade::demonstrationMoves($round) as $move) {
                $this->postJson(route('student.games.step', [$run->child_profile_id, $run]), ['step' => $step, 'turn' => $turn++] + $move)
                    ->assertOk();
            }
        }
    }
}
