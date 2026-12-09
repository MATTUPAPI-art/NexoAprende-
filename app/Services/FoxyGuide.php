<?php

namespace App\Services;

use App\Models\ChildProfile;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class FoxyGuide
{
    public const STUDENT_TOPICS = ['start' => '¿Cómo empiezo?', 'stuck' => '¿Qué hago si me cuesta?', 'rest' => '¿Puedo tomar una pausa?'];

    private const STUDENT_TIPS = [
        'infantil' => ['start' => 'Elige un juego y mira el primer ejemplo.', 'stuck' => 'Mira con calma, prueba una pista y pide ayuda a tu tutor si quieres.', 'rest' => 'Sí. Suelta la pantalla, descansa y vuelve cuando estés listo.'],
        'preadolescente' => ['start' => 'Elige una misión, lee la consigna y prueba el primer desafío.', 'stuck' => 'Divide el reto en pasos. Usa una pista y prueba otra estrategia.', 'rest' => 'Puedes pausar la actividad y retomar tu partida guardada.'],
        'adolescente' => ['start' => 'Elige un objetivo concreto y practica una actividad a tu ritmo.', 'stuck' => 'Identifica qué paso necesitas practicar y ensaya otra estrategia con una pista.', 'rest' => 'Haz una pausa y retoma el objetivo cuando te sea útil. El tiempo no define tu avance.'],
    ];

    public static function studentTip(ChildProfile $profile, string $topic): string
    {
        return self::STUDENT_TIPS[$profile->ageGroup()][$topic];
    }

    public static function studentTopic(string $question): ?string
    {
        $normalized = trim(preg_replace('/[^a-z0-9]+/', ' ', Str::ascii(Str::lower($question))));

        return match ($normalized) {
            'hola', 'hola foxy', 'buenos dias', 'buenas tardes' => 'welcome',
            'como empiezo', 'por donde empiezo', 'como jugar', 'que juegos hay' => 'start',
            'ayuda', 'necesito ayuda', 'dame una pista', 'que hago si me cuesta', 'no entiendo' => 'stuck',
            'pausa', 'quiero descansar', 'puedo descansar', 'puedo tomar una pausa' => 'rest',
            default => null,
        };
    }

    public static function ownContext(User $user, int $profile): ?ChildProfile
    {
        return $user->isTutor() && StudentAutonomy::available()
            ? $user->childProfiles()->whereNotNull('autonomous_at')->find($profile) : null;
    }
    public const WELCOME = [
        'infantil' => 'Elige algo para jugar. Si necesitas una pausa, puedes volver después.',
        'preadolescente' => '¿Listo para una misión? También puedes continuar donde lo dejaste.',
        'adolescente' => 'Puedes revisar tus objetivos, retomar tareas o practicar a tu ritmo.',
    ];

    public const SITUATIONS = [
        'routine' => ['Quiero organizar una rutina de práctica', ['plan', 'pause']],
        'tracking' => ['Quiero revisar los resultados de las actividades', ['compare', 'plan']],
        'permissions' => ['Quiero controlar qué se comparte', ['consent']],
        'access' => ['Necesito encontrar las actividades asignadas', ['tasks']],
        'rewards' => ['Quiero entender los puntos y recompensas', ['rewards']],
        'games' => ['Quiero conocer los juegos y los niveles', ['games']],
        'supervision' => ['Quiero entrar o salir del modo supervisado', ['supervision']],
        'questionnaires' => ['Quiero usar los cuestionarios', ['questionnaires']],
        'tools' => ['Quiero encontrar las herramientas de Lúmina', ['tools']],
    ];

    private const TIPS = [
        'plan' => 'Elige una actividad y una meta semanal que se pueda cumplir. Revisa la rutina al final de la semana y ajusta la meta si hace falta.',
        'pause' => 'Acuerda pausas y deja tiempo para retomar. Las actividades se pueden repetir. La velocidad no decide cuándo avanzar.',
        'compare' => 'Abre Seguimiento y filtra por actividad. Compara sesiones del mismo nivel, versión y etapa. Usa los resultados para conversar sobre la práctica.',
        'consent' => 'Desde el perfil, abre Profesionales. Revisa o retira los permisos de progreso y de cuestionarios por separado.',
        'tasks' => 'En el panel del perfil, abre Actividades asignadas o Cuestionarios asignados. Cada sección muestra las tareas disponibles.',
    ];

    public function answer(string $scenario): array
    {
        [$question, $allowed] = self::SITUATIONS[$scenario];
        $selected = count($allowed) > 1 ? $this->selectTip($question, $allowed) : null;

        $tip = $selected ?? $allowed[0];

        return ['text' => self::TIPS[$tip] ?? FoxyKnowledge::answers()[$tip], 'assisted' => $selected !== null];
    }

    private function selectTip(string $question, array $allowed): ?string
    {
        $model = config('foxy.model');
        if (!config('foxy.ollama') || !is_string($model) || !preg_match('/^llama[0-9a-z.]*:[a-z0-9_.-]+$/D', $model)) {
            return null;
        }

        $client = Http::baseUrl('http://127.0.0.1:11434')->acceptJson()->withoutRedirecting()
            ->connectTimeout(1)->timeout(8)->withOptions(['proxy' => '']);

        try {
            $availability = $client->get('/api/tags');
            $models = $availability->json('models');
            if (!$availability->successful() || !is_array($models) || !in_array($model, array_column($models, 'name'), true)) {
                return null;
            }
            $choices = array_intersect_key(['plan' => 'plan semanal', 'pause' => 'pausas', 'compare' => 'comparar sesiones'], array_flip($allowed));
            $response = $client->post('/api/generate', [
                'model' => $model, 'stream' => false, 'format' => [
                    'type' => 'object', 'required' => ['tip'], 'additionalProperties' => false,
                    'properties' => ['tip' => ['type' => 'string', 'enum' => $allowed]],
                ],
                'options' => ['temperature' => 0, 'num_predict' => 24],
                'prompt' => 'Elige una clave. Solo JSON {"tip":"clave"}. '.$question.' '
                    .json_encode($choices, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            ]);
            if (!$response->successful()) {
                return null;
            }
            $payload = $response->json('response');
            $selection = is_string($payload) && strlen($payload) <= 160 ? json_decode($payload, true) : null;
            $tip = $selection['tip'] ?? null;

            return is_string($tip) && in_array($tip, $allowed, true) ? $tip : null;
        } catch (ConnectionException) {
            return null;
        }
    }
}
