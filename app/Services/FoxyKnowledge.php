<?php

namespace App\Services;

class FoxyKnowledge
{
    public static function answers(): array
    {
        $games = implode(', ', array_column(ActivityCatalog::ITEMS, 'area'));

        return [
            'greeting' => '¡Hola! Soy Foxy. Puedo orientarte sobre Lúmina, sus juegos, los puntos y cómo practicar a tu ritmo.',
            'platform' => 'Lúmina es una plataforma de apoyo educativo. El estudiante puede practicar con juegos y actividades. Su tutor y los profesionales autorizados pueden acompañar el aprendizaje y consultar el progreso según sus permisos.',
            'supervision' => 'En el panel familiar, pulsa «Ingresar al perfil». En modo supervisado, usa «Salir» y escribe la contraseña del tutor. Si una sección está restringida, esa pantalla también ofrece volver al perfil o abrir la salida.',
            'games' => "Lúmina incluye {$games}. Cada juego tiene ".EducationalLevels::MAX_LEVEL.' niveles. Abre Juegos en el perfil. El nivel siguiente se abre al cumplir el objetivo anterior. Las pistas y el cronómetro opcional no quitan puntos.',
            'rewards' => 'Abre «Puntos y recompensas» desde el panel del estudiante. El primer aprobado de un nivel y las tareas y cuestionarios completados pueden dar puntos. Repetir un nivel ya aprobado no vuelve a dar el premio. La racha cuenta días de práctica registrada y no reduce tu saldo. Puedes hacer pausas.',
            'questionnaires' => 'El tutor abre «Cuestionarios» en el perfil para responder tareas asignadas. El profesional prepara y publica una versión desde Cuestionarios y la asigna a un perfil cuyo tutor autorizó ese permiso. Las respuestas conservan la versión entregada.',
            'tracking' => 'Abre «Seguimiento» desde el perfil. Puedes filtrar por actividad, nivel y fecha. El gráfico y la comparación muestran sesiones equivalentes. La duración incluye pausas. Los resultados se usan para acompañamiento educativo.',
            'perms' => 'En el panel familiar abre «Profesionales» en la tarjeta del perfil. Los permisos de progreso y cuestionarios se conceden por separado. Un tutor puede habilitar mensajes privados con un profesional verificado y permiso de progreso activo. Retirar el acceso bloquea los enlaces y avisos del hilo.',
            'tools' => 'Desde el perfil familiar puedes abrir Rutina, Seguimiento, Profesionales y las tareas asignadas. Los adultos encuentran el chat y las ayudas rápidas en Foxy. Durante la supervisión, Foxy ofrece ayudas escritas previamente.',
        ];
    }

    public static function answer(string $question): ?string
    {
        foreach ([
            'greeting' => '/^[¡!\s]*(?:hola(?:,?\s+foxy)?|buenos d[ií]as|buenas (?:tardes|noches))[!.\s]*$/iu',
            'supervision' => '/modo supervisado|ingresar al perfil|salir del perfil/iu',
            'games' => '/(?:juegos|niveles).{0,18}l[uú]mina|cu[aá]ntos (?:juegos|niveles)|qu[eé] juegos.{0,18}(?:hay|tiene|puedo)/iu',
            'rewards' => '/puntos y recompensas|(?:ganar|canjear|usar|funcionan) (?:los )?puntos|(?:c[oó]mo|qu[eé]).{0,22}(?:racha|recompensas)/iu',
            'questionnaires' => '/(?:asignar|responder|ver|publicar).{0,22}cuestionario/iu',
            'tracking' => '/(?:ver|abrir|consultar).{0,18}(?:seguimiento|progreso)/iu',
            'perms' => '/(?:habilitar|retirar|revocar|activar).{0,25}(?:permiso|mensaj|consentimiento)/iu',
            'tools' => '/herramientas.{0,12}(?:lúmina|lumina)/iu',
            'platform' => '/(?:qu[eé] (?:es|hace|ofrece)|para qu[eé] sirve) l[uú]mina/iu',
        ] as $topic => $pattern) {
            if (preg_match($pattern, $question)) {
                return self::answers()[$topic];
            }
        }

        return null;
    }

    public static function prompt(): string
    {
        $entryPoints = array_map(fn ($name) => route($name, absolute: false),
            ['dashboard', 'professional.dashboard', 'professional.questionnaires.index', 'foxy.show', 'student.exit']);

        return implode("\n", self::answers())."\nRutas de entrada: ".implode(', ', $entryPoints).'.';
    }
}
