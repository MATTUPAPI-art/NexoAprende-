<?php

namespace App\Services;

use App\Models\ChildProfile;

class StudentExperience
{
    public const AVATARS = [
        'fox' => 'Zorro', 'owl' => 'Búho', 'robot' => 'Robot',
        'guardian' => 'Guardián del bosque', 'princess' => 'Princesa lunar',
        'explorer' => 'Explorador de islas', 'skater' => 'Patinador',
        'musician' => 'Artista sonoro', 'dragon' => 'Dragón',
    ];

    public const AVATAR_COLLECTIONS = [
        'Animalitos' => ['fox', 'owl'],
        'Héroes y heroínas' => ['guardian', 'robot'],
        'Princesas y fantasía' => ['princess'],
        'Exploración' => ['explorer', 'musician'],
        'Velocidad' => ['skater'],
        'Naturaleza y magia' => ['dragon'],
    ];

    public const FEATURED_GAMES = [
        'infantil' => ['attention-dogs', 'spot-differences'],
        'preadolescente' => ['word-search', 'memory-pairs'],
        'adolescente' => ['reading-story', 'word-guess'],
    ];

    public const DISPLAYS = ['default' => 'Estándar', 'large' => 'Texto amplio', 'quiet' => 'Vista sencilla'];

    public const STAGE_THEMES = ['infantil' => 'exploradores', 'preadolescente' => 'aventureros', 'adolescente' => 'desafios'];

    public const STAGES = [
        'infantil' => ['Exploradores', 'Elige una actividad para empezar. Puedes tomarte una pausa.'],
        'preadolescente' => ['Aventureros', 'Elige una misión o retoma una tarea pendiente.'],
        'adolescente' => ['Desafíos', 'Organiza tus objetivos y consulta tu recorrido.'],
    ];

    public static function completedRoutine(ChildProfile $profile): int
    {
        if (!$profile->routine_activity) {
            return 0;
        }

        return $profile->activityResults()->where('activity_code', $profile->routine_activity)
            ->where('completed', true)->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count();
    }

    public static function achievements(int $completed, int $variety, bool $routineMet): array
    {
        return array_filter([
            'Primer paso' => $completed >= 1,
            'En marcha' => $completed >= 5,
            'Exploración variada' => $variety >= 3,
            'Meta semanal' => $routineMet,
        ]);
    }
}
