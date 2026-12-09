<?php

namespace Tests\Feature;

use App\Models\ChildProfile;
use App\Models\User;
use App\Services\ProgressInsights;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProgressInsightsTest extends TestCase
{
    public function test_history_filters_by_activity_and_date_within_one_profile(): void
    {
        $profile = $this->createProfile();
        $other = $profile->user->childProfiles()->create(['name' => 'Otro perfil ficticio', 'age' => 8]);
        foreach ([[$profile, 'reading-story', '2026-12-06 07:00:00'], [$profile, 'memory-pairs', '2026-12-06 07:00:00'],
            [$profile, 'reading-story', '2026-12-05 07:00:00'], [$other, 'reading-story', '2026-12-06 07:00:00']] as [$owner, $code, $date]) {
            $result = $owner->activityResults()->make(['activity_code' => $code, 'correct_answers' => 3, 'errors' => 1,
                'attempts' => 4, 'duration_seconds' => 15, 'level' => 1, 'completed' => true]);
            $result->forceFill(['created_at' => $date])->save();
        }
        $this->actingAs($profile->user)->get(route('child-profiles.progress', [$profile, 'activity' => 'reading-story', 'from' => '2026-12-06', 'to' => '2026-12-06']))
            ->assertOk()->assertViewHas('results', fn ($items) => $items->count() === 1 && $items[0]->child_profile_id === $profile->id)
            ->assertViewHas('tracking', function ($tracking) {
                $row = $tracking['timeline']->sole();
                return $row->day === '2026-12-06' && $row->activity_code === 'reading-story'
                    && (int) $row->level === 1 && (int) $row->correct === 3 && (int) $row->errors === 1;
            });
    }

    use RefreshDatabase;

    public function test_period_comparison_uses_level_and_compatible_attempts_even_when_a_demo_is_more_recent(): void
    {
        $profile = $this->createProfile();
        foreach ([
            [3, 'infantil', '2026-12-05 14:00:00', 50],
            [3, 'adolescente', '2026-12-05 15:00:00', 60],
            [3, 'infantil', '2026-12-07 13:00:00', 30],
            [3, null, '2026-12-07 15:00:00', 90],
            [4, 'infantil', '2026-12-07 16:00:00', 70],
        ] as [$level, $stage, $date, $seconds]) {
            $result = $profile->activityResults()->make(['activity_code' => 'attention-dogs', 'level' => $level,
                'correct_answers' => 3, 'errors' => 1, 'attempts' => 4, 'duration_seconds' => $seconds, 'completed' => true,
                'game_version' => $stage ? 2 : null]);
            $result->forceFill(['created_at' => $date])->save();
            if ($stage) {
                (new \App\Models\EducationalGameAttempt())->forceFill(['child_profile_id' => $profile->id,
                    'activity_result_id' => $result->id, 'game' => 'attention-dogs', 'stage' => $stage,
                    'version' => 2, 'level' => $level, 'cards' => []])->save();
            }
        }
        $tracking = app(\App\Services\EducationalTracking::class)->for($profile,
            ['level' => 3, 'from' => '2026-12-06', 'to' => '2026-12-07'], 1);
        $this->assertSame(3, $tracking['periods']['anchor']->level);
        $this->assertEquals([1, 1], array_map(fn ($window) => $window['result']->sessions, $tracking['periods']['windows']));
        $this->assertEquals([50, 30], array_map(fn ($window) => $window['result']->seconds, $tracking['periods']['windows']));
        $this->assertSame([3], $tracking['byLevel']['attention-dogs']->pluck('level')->all());
    }

    public function test_it_calculates_progress_summary(): void
    {
        $profile = $this->createProfile();

        $profile->activityResults()->create([
            'activity_code' => 'attention-dogs',
            'correct_answers' => 2,
            'errors' => 4,
            'attempts' => 6,
            'duration_seconds' => 60,
            'level' => 1,
            'completed' => true,
        ]);

        $profile->activityResults()->create([
            'activity_code' => 'attention-dogs',
            'correct_answers' => 4,
            'errors' => 1,
            'attempts' => 5,
            'duration_seconds' => 40,
            'level' => 2,
            'completed' => true,
        ]);

        $progress = app(ProgressInsights::class)
            ->for($profile);

        $this->assertSame(
            2,
            $progress['summary']['sessions']
        );

        $this->assertSame(
            3.0,
            $progress['summary']['average_correct']
        );

        $this->assertSame(
            2.5,
            $progress['summary']['average_errors']
        );

        $this->assertSame(
            50.0,
            $progress['summary']['average_time']
        );

        $this->assertSame(
            2,
            $progress['summary']['highest_level']
        );
    }

    public function test_it_detects_descriptive_improvement(): void
    {
        $profile = $this->createProfile();

        $profile->activityResults()->create([
            'activity_code' => 'attention-dogs',
            'correct_answers' => 2,
            'errors' => 4,
            'attempts' => 6,
            'duration_seconds' => 60,
            'level' => 1,
            'completed' => true,
            'created_at' => now()->subDay(),
            'updated_at' => now()->subDay(),
        ]);

        $profile->activityResults()->create([
            'activity_code' => 'attention-dogs',
            'correct_answers' => 4,
            'errors' => 1,
            'attempts' => 5,
            'duration_seconds' => 40,
            'level' => 1,
            'completed' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $progress = app(ProgressInsights::class)
            ->for($profile);

        $this->assertSame(
            'positive',
            $progress['insight']['type']
        );

        $this->assertSame(
            'Avance observado',
            $progress['insight']['title']
        );

        $this->assertStringContainsString(
            'aumentó 2 acierto(s)',
            $progress['insight']['message']
        );

        $this->assertStringContainsString(
            'redujo 3 error(es)',
            $progress['insight']['message']
        );

        $this->assertStringContainsString(
            'redujo su tiempo en 20 s',
            $progress['insight']['message']
        );
    }

    public function test_tutor_receives_progress_data(): void
    {
        $profile = $this->createProfile();

        $response = $this
            ->actingAs($profile->user)
            ->get(route(
                'child-profiles.progress',
                $profile
            ));

        $response
            ->assertOk()
            ->assertViewHas('summary')
            ->assertViewHas('activitySummaries')
            ->assertViewHas('insight');
    }

    private function createProfile(): ChildProfile
    {
        $tutor = User::factory()->create([
            'role' => 'tutor',
        ]);

        return $tutor->childProfiles()->create([
            'name' => 'Perfil de prueba',
            'age' => 10,
        ]);
    }
}
