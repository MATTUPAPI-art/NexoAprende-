<?php

namespace App\Services;

class ActivityCatalog
{
    public const LEVEL_ONLY = ['word-search', 'spot-differences', 'word-guess'];

    public static function usesLegacyRoute(string $code): bool
    {
        return isset(self::ITEMS[$code]['route']);
    }
    public static function settings(): \Illuminate\Support\Collection
    {
        return \Illuminate\Support\Facades\Schema::hasTable('educational_activity_settings')
            ? \Illuminate\Support\Facades\DB::table('educational_activity_settings')->get()->keyBy('activity_code')
            : collect();
    }

    public const ITEMS = [
        'attention-dogs' => ['name' => 'Encuentra los perros', 'area' => 'Atención visual', 'route' => 'child-profiles.activities.attention'],
        'memory-pairs' => ['name' => 'Encuentra las parejas', 'area' => 'Memoria visual', 'route' => 'child-profiles.activities.memory'],
        'reading-story' => ['name' => 'Completa la historia', 'area' => 'Lectura comprensiva', 'route' => 'child-profiles.activities.reading'],
        'word-search' => ['name' => 'Sopa de letras', 'area' => 'Sopa de letras'],
        'spot-differences' => ['name' => 'Encuentra las diferencias', 'area' => 'Encuentra las diferencias'],
        'word-guess' => ['name' => 'Palabra escondida', 'area' => 'Ahorcado educativo'],
    ];
}
