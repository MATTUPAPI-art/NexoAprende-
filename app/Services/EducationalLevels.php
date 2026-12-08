<?php

namespace App\Services;

class EducationalLevels
{
    public const VERSION = 2;
    public const MAX_LEVEL = 50;

    public const MODES = [
        'attention-dogs' => ['Reconocimiento visual', 'Búsqueda', 'Patrones', 'Distractores', 'Atención selectiva'],
        'memory-pairs' => ['Pares', 'Secuencias', 'Posiciones', 'Reconocimiento', 'Recuperación'],
        'reading-story' => ['Letras y sílabas', 'Imágenes y palabras', 'Formación de palabras', 'Comprensión', 'Lectura e inferencias'],
        'word-search' => ['Palabras cortas', 'Busca por filas', 'Filas y columnas', 'Busca en sentido inverso', 'Cruces y diagonales'],
        'spot-differences' => ['Objetos cambiados', 'Compara posiciones', 'Fíjate en la fila', 'Distractores parecidos', 'Observación detallada'],
        'word-guess' => ['Letra que falta', 'Palabras y pistas', 'Completa el hueco', 'Palabras largas', 'Vocabulario de ciencia y cultura'],
    ];

    private const LEGACY_MODES = [
        'attention-dogs' => ['Reconocimiento visual', 'Búsqueda', 'Patrones', 'Distractores'],
        'memory-pairs' => ['Pares', 'Secuencias', 'Reconocimiento', 'Retención'],
        'reading-story' => ['Letras', 'Asociación', 'Formación de palabras', 'Comprensión'],
    ];

    private const SYMBOLS = ['▲', '■', '●', '★', '◆', '☀', '☾', '♥', '✚', '⬟', '♣', '♪'];
    private const OBJECTS = ['🐱', '🦊', '🐢', '🐝', '🌙', '🌻', '🚲', '🚂', '🍎', '📚', '⚓', '🎒'];
    private const PICTURES = [
        ['🐱', 'gato', 'Animal que maúlla'], ['🌙', 'luna', 'Ilumina la noche'], ['🚂', 'tren', 'Viaja sobre rieles'],
        ['🌻', 'girasol', 'Flor amarilla y alta'], ['🚲', 'bicicleta', 'Vehículo de dos ruedas y pedales'],
        ['🎒', 'mochila', 'Bolso que se lleva en la espalda'], ['⚓', 'ancla', 'Sujeta una embarcación'],
        ['🧭', 'brújula', 'Instrumento para orientarse'], ['🔭', 'telescopio', 'Instrumento para observar objetos lejanos'],
    ];
    private const SYLLABLES = [['luna', 'lu'], ['nube', 'nu'], ['mesa', 'me'], ['flor', 'flor'], ['libro', 'li'], ['semilla', 'se'], ['piano', 'pia'], ['barco', 'bar'], ['puente', 'puen'], ['brújula', 'brú'], ['volcán', 'vol'], ['telescopio', 'te']];

    public static function mode(string $game, int $level, int $version = self::VERSION): string
    {
        return $version === 1 && isset(self::LEGACY_MODES[$game]) ? self::LEGACY_MODES[$game][min(3, intdiv($level - 1, 13))]
            : self::MODES[$game][intdiv($level - 1, 10)];
    }

    public static function defaults(int $level, string $stage): array
    {
        $offset = array_search($stage, ['infantil', 'preadolescente', 'adolescente'], true);
        return ['questions' => 4 + intdiv($level - 1, 10), 'options' => min(8, 3 + (int) $offset + intdiv($level - 1, 12))];
    }

    private const WORDS = [
        ['luna', 'Ilumina la noche'], ['tren', 'Viaja por rieles'], ['nube', 'Puede traer lluvia'],
        ['flor', 'Crece en el jardín'], ['mesa', 'Tiene patas y sirve para apoyar cosas'],
        ['libro', 'Tiene páginas'], ['piano', 'Instrumento con teclas'], ['barco', 'Viaja por el agua'],
        ['puente', 'Permite cruzar un río'], ['semilla', 'Puede convertirse en planta'],
        ['bosque', 'Lugar con muchos árboles'], ['brújula', 'Ayuda a encontrar el norte'],
        ['cuaderno', 'Sirve para tomar apuntes'], ['telescopio', 'Ayuda a observar objetos lejanos'],
        ['biblioteca', 'Lugar para consultar o prestar libros'], ['volcán', 'Montaña que puede expulsar lava'],
    ];

    private const STORIES = [
        ['Ana guardó el cuaderno en la mochila antes de salir.', '¿Qué guardó Ana?', 'el cuaderno', 'la botella', 'la chaqueta', 'el mapa'],
        ['Leo se refugió bajo el techo del quiosco cuando empezó a llover.', '¿Por qué buscó refugio Leo?', 'porque llovía', 'porque tenía hambre', 'porque hacía calor', 'porque perdió un lápiz'],
        ['Mara puso la planta junto a la ventana. Allí recibía luz toda la mañana.', '¿Qué buscaba Mara al mover la planta?', 'que recibiera luz', 'que no creciera', 'que ocupara más espacio', 'que se secara la maceta'],
        ['El grupo debía entregar un cartel el viernes. El jueves, cada persona revisó una parte distinta y luego reunieron sus correcciones.', '¿Qué hicieron el jueves?', 'revisaron partes del cartel', 'entregaron el cartel', 'dibujaron carteles nuevos', 'cambiaron la fecha de entrega'],
        ['Al comparar dos rutas, Inés vio que la corta tenía escaleras y la larga tenía una rampa. Eligió la segunda para que todo el equipo pudiera pasar.', '¿Qué criterio usó Inés?', 'que la ruta fuera accesible', 'que la ruta fuera la más corta', 'que tuviera escaleras', 'que fuera una ruta conocida'],
        ['En el ensayo, el grupo anotó que una planta creció más cerca de la ventana. Como solo probaron dos macetas, acordaron repetir la observación antes de generalizar.', '¿Por qué acordaron repetir?', 'porque la observación era limitada', 'porque olvidaron tomar apuntes', 'porque todas las macetas crecieron igual', 'porque cambiaron de planta'],
    ];

    private const INFERENCES = [
        ['El mercado cerraba pronto. Sara miró el reloj y guardó su juego antes de salir.', '¿Por qué guardó el juego?', 'quería llegar a tiempo', 'quería dormir', 'buscaba otro juego', 'el mercado ya había abierto'],
        ['Al salir, Tomás vio charcos en la vereda y gotas que caían del techo. Había estado dentro toda la tarde.', '¿Qué pudo pasar mientras Tomás estaba dentro?', 'llovió', 'nevó dentro de la casa', 'el techo se secó', 'no pasó nada'],
        ['El cartel decía que quedaban pocos lugares. Al anotarse, Nora eligió la función del sábado porque la del viernes estaba completa.', '¿Qué dato limitó su decisión?', 'la disponibilidad de lugares', 'el precio del cartel', 'el color de las entradas', 'el nombre de la función'],
        ['En un trabajo de equipo, dos personas encontraron resultados distintos con materiales diferentes. Propusieron repetir el ensayo usando los mismos materiales.', '¿Qué querían comprobar?', 'si los materiales influían', 'quién trabajó más rápido', 'si podían cambiar el tema', 'quién escribió más'],
        ['Un informe describía un sendero como abierto. El informe era de ayer y esa mañana una tormenta había derribado ramas.', '¿Qué conviene hacer antes de recorrerlo?', 'consultar un aviso actualizado', 'dar por seguro que sigue abierto', 'ignorar la tormenta', 'elegir por el color del mapa'],
        ['En dos clases se ensayó una rutina de lectura. Cada una eligió un texto de longitud distinta. Al terminar, ambas dijeron que les tomó un tiempo diferente.', '¿Por qué el tiempo por sí solo no permite comparar la rutina?', 'los textos tenían distinta longitud', 'las dos clases leyeron el mismo texto', 'nadie registró el tiempo', 'las dos clases usaron la misma rutina'],
    ];

    public function build(string $game, int $level, string $stage, int $seed, ?int $questions = null, ?int $choices = null): array
    {
        $stageIndex = array_search($stage, ['infantil', 'preadolescente', 'adolescente'], true);
        if (!isset(self::MODES[$game]) || $level < 1 || $level > self::MAX_LEVEL || $stageIndex === false) {
            throw new \InvalidArgumentException('Configuración de nivel inválida.');
        }
        $rng = new \Random\Randomizer(new \Random\Engine\Mt19937($seed));
        $mode = intdiv($level - 1, 10);
        $steps = $questions ?? 4 + intdiv($level - 1, 10);
        $width = $choices ?? min(8, 3 + $stageIndex + intdiv($level - 1, 12));
        $cards = [];
        $wordOrder = $rng->shuffleArray(array_keys(self::WORDS));
        $extensions = isset(self::LEGACY_MODES[$game]) ? null : new AdditionalEducationalGames;
        $storyOrder = $rng->shuffleArray(array_keys(self::STORIES));
        for ($step = 0; $step < $steps; $step++) {
            $card = match ($game) {
                'attention-dogs' => $this->attention($rng, $mode, $width, $level, $stageIndex),
                'memory-pairs' => $this->memory($rng, $mode, $width, $level),
                'reading-story' => $this->reading($rng, $mode, $stageIndex, $wordOrder[$step], $storyOrder[$step % count($storyOrder)], $level, $step),
                default => $extensions->card($game, $level, $stageIndex, $step, $rng),
            };
            if ($choices !== null && count($card['options']) > $choices) {
                $answer = $card['options'][$card['answer']];
                $distractors = array_values(array_diff($card['options'], [$answer]));
                $card['options'] = $rng->shuffleArray([$answer, ...array_slice($distractors, 0, $choices - 1)]);
                $card['answer'] = array_search($answer, $card['options'], true);
            }
            $cards[] = $card;
        }

        return ['mode' => self::mode($game, $level), 'cards' => $cards];
    }

    private function attention(\Random\Randomizer $rng, int $mode, int $width, int $level, int $stage): array
    {
        $pool = $stage === 0 || $mode < 2 ? self::OBJECTS : self::SYMBOLS;
        [$a, $b, $c, $d] = $rng->shuffleArray($pool);
        $options = array_slice($rng->shuffleArray(array_values(array_diff($pool, [$a]))), 0, $width - 1);
        [$prompt, $answer, $choices, $hint] = match ($mode) {
            0 => ["Selecciona el objeto $a.", $a, [$a, ...$options], 'Compara la forma con el objeto de la consigna.'],
            1 => ["Encuentra el grupo que contiene $a.", "$b $a $c", ["$b $a $c", ...array_map(fn ($v) => "$b $v $c", $options)], 'Revisa cada grupo de izquierda a derecha.'],
            2 => $level < 26
                ? ["Completa el patrón: $a $b $a $b $a …", $b, [$a, ...$options, $b], 'Fíjate en la pareja que se repite.']
                : ["Completa el patrón: $a $b $c $a $b …", $c, [$a, ...$options, $c], 'Busca el grupo de tres que se repite.'],
            3 => ["Reconoce el orden exacto: $a $b $c.", "$a $b $c", ["$a $b $c", "$b $c $a", "$a $c $b", "$c $b $a", ...array_map(fn ($v) => "$a $b $v", array_slice($options, 0, max(0, $width - 4)))], 'Observa qué símbolo va en el medio.'],
            4 => ["Busca el grupo que contiene $a y $b sin incluir $c.", "$a $d $b", ["$a $d $b", "$a $c $b", "$a $c $d", "$b $d $c", "$d $b $d"], 'Comprueba primero los dos objetivos y luego descarta el símbolo prohibido.'],
        };
        return $this->card($rng, $prompt, $answer, $choices, $hint);
    }

    private function memory(\Random\Randomizer $rng, int $mode, int $width, int $level): array
    {
        $symbols = $rng->shuffleArray($level < 20 ? self::OBJECTS : self::SYMBOLS);
        $count = min(5, 2 + intdiv($level - 1, 18) + ($width >= 6 ? 1 : 0));
        $sequence = array_slice($symbols, 0, $count);
        $preview = implode(' · ', $sequence);
        if ($mode === 0) {
            $preview = $symbols[0].' → '.$symbols[1].' | '.$symbols[2].' → '.$symbols[3];
            return $this->card($rng, '¿Qué símbolo acompañaba a '.$symbols[0].'?', $symbols[1], array_slice($symbols, 1, $width), 'Puedes repasar las parejas.', $preview);
        }
        $index = $rng->getInt(0, $count - 1);
        $answer = $sequence[$index];
        $choices = [$answer, ...array_slice($mode === 3 ? array_slice($symbols, $count) : array_values(array_diff($symbols, [$answer])), 0, $width - 1)];
        $prompt = match ($mode) {
            1 => '¿Qué símbolo estaba en el lugar '.($index + 1).' de la secuencia?',
            2 => '¿Qué símbolo ocupaba la casilla '.chr(65 + $index).'?',
            3 => '¿Cuál de estos símbolos aparecía en el grupo?',
            4 => '¿Cuál completaba este grupo? '.implode(' · ', array_replace($sequence, [$index => '?'])),
        };
        if ($mode === 2) {
            $preview = implode(' | ', array_map(fn ($i, $symbol) => chr(65 + $i).': '.$symbol, array_keys($sequence), $sequence));
        }

        return $this->card($rng, $prompt, $answer, $choices, 'Puedes volver a mirar la secuencia.', $preview);
    }

    private function reading(\Random\Randomizer $rng, int $mode, int $stage, int $index, int $story, int $level, int $step): array
    {
        if ($mode >= 3) {
            $bank = $mode === 4 ? self::INFERENCES : self::STORIES;
            $entry = $bank[$story % 2 + $stage * 2];
            [$text, $question, $answer] = $entry;
            $distractors = array_slice($entry, 3);
            return $this->card($rng, $text.' '.$question, $answer, [$answer, ...array_slice($distractors, 0, 2 + min(1, $stage))], 'Vuelve al texto y busca la frase que apoya tu respuesta.');
        }
        if ($mode === 1 && $step % 2 === 0) {
            [$symbol, $answer, $description] = self::PICTURES[($index + $stage * 2) % count(self::PICTURES)];
            $others = array_values(array_diff(array_column(self::PICTURES, 1), [$answer]));
            return $this->card($rng, 'Elige la palabra que representa la imagen.', $answer,
                [$answer, ...array_slice($rng->shuffleArray($others), 0, 2 + $stage)], $description.'.')
                + ['picture' => $symbol, 'picture_description' => $description];
        }
        if ($mode === 0 && ($level >= 5 || $step % 2 === 1)) {
            [$word, $first] = self::SYLLABLES[($index + $stage * 2) % count(self::SYLLABLES)];
            $choices = array_values(array_diff(array_column(self::SYLLABLES, 1), [$first]));
            return $this->card($rng, "¿Con qué sílaba empieza «{$word}»?", $first, [$first, ...array_slice($rng->shuffleArray($choices), 0, 2 + $stage)], 'Pronuncia la palabra por partes.');
        }
        $index = ($index + 4 * $stage) % count(self::WORDS);
        [$word, $clue] = self::WORDS[$index];
        $initial = mb_substr($word, 0, 1);
        if ($mode === 0) {
            return $this->card($rng, "¿Con qué letra empieza «{$word}»?", $initial, [$initial, 'm', 'p', 's', 't'], 'Lee o pronuncia la primera parte de la palabra.');
        }
        $other = array_column(self::WORDS, 0);
        $choices = [$word, ...array_slice($rng->shuffleArray(array_values(array_diff($other, [$word]))), 0, 2 + $stage)];
        if ($mode === 1) {
            return $this->card($rng, 'Elige la palabra que coincide con la pista: '.$clue.'.', $word, $choices, 'Lee la pista completa antes de elegir.');
        }
        $letters = preg_split('//u', $word, -1, PREG_SPLIT_NO_EMPTY);
        return $this->card($rng, '¿Qué palabra puedes formar con estas letras? '.implode(' · ', $rng->shuffleArray($letters)), $word, $choices, $clue.'.');
    }

    private function card(\Random\Randomizer $rng, string $prompt, string $answer, array $choices, string $hint, ?string $preview = null): array
    {
        $options = $rng->shuffleArray(array_values(array_unique($choices)));
        return ['prompt' => $prompt, 'options' => $options, 'answer' => array_search($answer, $options, true), 'hint' => $hint, 'preview' => $preview];
    }
}
