<?php

namespace App\Services;

use App\Models\ChildProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardPreferences
{
    public const COLORS = [
        'pink' => ['Rosado', '#f2accc'], 'blue' => ['Azul', '#a8b8ee'], 'green' => ['Verde', '#a7d8bd'],
        'purple' => ['Morado', '#c7b1ec'], 'cyan' => ['Celeste', '#a8ddeb'], 'orange' => ['Naranja', '#f3c19e'],
    ];

    public const AVATARS = ['fox', 'owl', 'robot'];

    public static function available(User|ChildProfile $owner): bool
    {
        return Schema::hasColumn($owner->getTable(), 'dashboard_preferences');
    }

    public static function read(User|ChildProfile $owner): array
    {
        return json_decode($owner->getRawOriginal('dashboard_preferences') ?? '{}', true, flags: JSON_THROW_ON_ERROR) ?? [];
    }

    public static function backdrop(User|ChildProfile $owner): array
    {
        $data = self::read($owner);
        return [self::COLORS[$data['background'] ?? ''][1] ?? null, (int) ($data['intensity'] ?? 45)];
    }

    public static function studentAvatarOverrides(array $profileIds): array
    {
        if (!$profileIds || !LearningRewards::available()) {
            return [];
        }

        return DB::table('student_reward_preferences')->whereIn('child_profile_id', $profileIds)
            ->pluck('equipped', 'child_profile_id')
            ->filter(fn ($equipped) => (json_decode($equipped, true)['avatar'] ?? null) === 'ilustracion-lunar')
            ->map(fn () => 'lunar')->all();
    }
}
