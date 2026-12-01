<?php

namespace App\Services;

class ActivityCatalog
{
    public const ITEMS = [
        'attention-dogs' => ['name' => 'Encuentra los perros', 'area' => 'Atención visual', 'route' => 'child-profiles.activities.attention'],
        'memory-pairs' => ['name' => 'Encuentra las parejas', 'area' => 'Memoria visual', 'route' => 'child-profiles.activities.memory'],
        'reading-story' => ['name' => 'Completa la historia', 'area' => 'Lectura comprensiva', 'route' => 'child-profiles.activities.reading'],
    ];
}
