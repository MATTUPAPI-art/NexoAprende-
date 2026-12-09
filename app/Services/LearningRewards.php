<?php

namespace App\Services;

use App\Models\ChildProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LearningRewards
{
    public const THEMES = ['system' => 'Del dispositivo', 'day' => 'Día', 'night' => 'Noche'];
    public const REMOVE_OUTFIT = 'foxy-outfit-none';

    public const REWARDS = [
        'explorador' => ['badge', 'Insignia de exploración', 10],
        'bosque' => ['palette', 'Fondo bosque', 15],
        'cielo' => ['palette', 'Fondo cielo', 15],
        'distintivo' => ['foxy', 'Distintivo de Foxy', 20],
        'ilustracion-lunar' => ['avatar', 'Retrato lunar', 25],
        'marco-dorado' => ['frame', 'Marco dorado', 15],
        'foxy-outfit-scholar' => ['foxy_outfit', 'Foxy estudioso', 15],
        'foxy-outfit-astronaut' => ['foxy_outfit', 'Foxy astronauta', 15],
        'foxy-outfit-athlete' => ['foxy_outfit', 'Foxy deportista', 15],
        'foxy-outfit-artist' => ['foxy_outfit', 'Foxy artista', 15],
        'foxy-outfit-detective' => ['foxy_outfit', 'Foxy detective', 15],
        'foxy-outfit-wizard' => ['foxy_outfit', 'Foxy mago', 15],
    ];

    public static function available(): bool
    {
        return once(fn () => Schema::hasTable('learning_point_events'));
    }

    public static function earn(int $profile, string $key, int $points, bool $practice = true): bool
    {
        return self::available() && (bool) DB::table('learning_point_events')->insertOrIgnore([
            'child_profile_id' => $profile, 'event_key' => $key, 'points' => $points,
            'activity_day' => $practice ? now('America/La_Paz')->toDateString() : null,
        ]);
    }

    public static function recognizeLevel(int $profile, string $game, int $level): void
    {
        self::earn($profile, 'practice:'.now('America/La_Paz')->toDateString(), 0);
        self::earn($profile, 'level:'.$game.':'.$level, 3);
    }

    public static function recognizeWithFoxy(int $profile): bool
    {
        $events = DB::table('learning_point_events')->where('child_profile_id', $profile);
        if (!(clone $events)->where('event_key', 'like', 'level:%')->exists()
            || (clone $events)->where('event_key', 'like', 'foxy:%')->exists()) {
            return false;
        }

        return self::earn($profile, 'foxy:goal', 1, false);
    }

    public static function summary(int $profile): ?array
    {
        if (!self::available()) {
            return null;
        }
        $events = DB::table('learning_point_events')->where('child_profile_id', $profile);
        $day = now('America/La_Paz')->startOfDay();
        $days = (clone $events)->whereNotNull('activity_day')->distinct()->pluck('activity_day')->flip();
        if (!$days->has($day->toDateString())) {
            $day->subDay();
        }
        for ($streak = 0; $days->has($day->toDateString()); $streak++) {
            $day->subDay();
        }
        $preferences = DB::table('student_reward_preferences')->where('child_profile_id', $profile)->first();
        $equipped = self::decodePreferences($preferences);
        $displayName = $equipped['_display_name'] ?? null;
        unset($equipped['_display_name']);
        $unlocks = (clone $events)->where('event_key', 'like', 'reward:%')->pluck('event_key')
            ->map(fn ($key) => substr($key, strlen('reward:')))->all();
        $nextCost = collect(array_diff_key(self::REWARDS, array_flip($unlocks)))->min(2);

        return [
            'balance' => (int) (clone $events)->sum('points'), 'streak' => $streak,
            'earned' => (int) (clone $events)->where('points', '>', 0)->sum('points'),
            'unlocks' => $unlocks, 'next_cost' => $nextCost,
            'theme' => $preferences?->theme ?? 'system',
            'equipped' => $equipped, 'display_name' => $displayName,
        ];
    }

    public static function foxyOutfit(int $profile): ?string
    {
        if (!self::available()) {
            return null;
        }
        $preferences = DB::table('student_reward_preferences')->where('child_profile_id', $profile)->first();
        $outfit = self::decodePreferences($preferences)['foxy_outfit'] ?? null;

        return is_string($outfit) && (self::REWARDS[$outfit][0] ?? null) === 'foxy_outfit' ? $outfit : null;
    }

    public static function updateDisplayName(int $profile, ?string $displayName): void
    {
        $preferences = DB::table('student_reward_preferences')->where('child_profile_id', $profile)->first();
        self::savePreferences($profile, $preferences?->theme ?? 'system', self::decodePreferences($preferences), $displayName);
    }

    private static function decodePreferences(?object $preferences): array
    {
        return json_decode($preferences?->equipped ?? '{}', true, flags: JSON_THROW_ON_ERROR);
    }

    private static function savePreferences(int $profile, string $theme, array $equipped, ?string $displayName): void
    {
        unset($equipped['_display_name']);
        if ($displayName !== null) {
            $equipped['_display_name'] = $displayName;
        }
        DB::table('student_reward_preferences')->updateOrInsert(['child_profile_id' => $profile],
            ['theme' => $theme, 'equipped' => json_encode((object) $equipped, JSON_THROW_ON_ERROR)]);
    }

    public static function customize(ChildProfile $profile, ?string $theme, ?string $reward): void
    {
        DB::transaction(function () use ($profile, $theme, $reward): void {
            ChildProfile::lockOwned($profile->id, $profile->user_id);
            $state = self::summary($profile->id);
            $equipped = $state['equipped'];
            if ($reward === self::REMOVE_OUTFIT) {
                unset($equipped['foxy_outfit']);
            } elseif ($reward) {
                [$category, , $cost] = self::REWARDS[$reward];
                if (!in_array($reward, $state['unlocks'], true)) {
                    if ($state['balance'] < $cost) {
                        throw \Illuminate\Validation\ValidationException::withMessages(['reward' => 'Aún faltan puntos para este canje.']);
                    }
                    self::earn($profile->id, 'reward:'.$reward, -$cost, false);
                }
                if ($category !== 'foxy_outfit' && ($equipped[$category] ?? null) === $reward) {
                    unset($equipped[$category]);
                } else {
                    $equipped[$category] = $reward;
                }
            }
            self::savePreferences($profile->id, $theme ?? $state['theme'], $equipped, $state['display_name']);
        });
    }
}
