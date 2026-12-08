<?php

namespace App\Services;

use Random\Engine\Mt19937;
use Random\Randomizer;

class InteractiveGameBoards
{
    private const MODES = [
        'attention-dogs' => ['Reconocimiento visual', 'Búsqueda visual', 'Patrones', 'Observación y orden', 'Atención selectiva'],
        'memory-pairs' => ['Primeras parejas', 'Parejas y posiciones', 'Tableros de memoria', 'Parejas y distractores', 'Memoria visual avanzada'],
        'word-search' => ['Primeros trayectos', 'Filas y columnas', 'Trayectos diagonales', 'Palabras entrecruzadas', 'Sopa de letras avanzada'],
        'spot-differences' => ['Cambios en el jardín', 'Compara escenas', 'Explora dos escenas', 'Observa los detalles', 'Cambios múltiples'],
        'word-guess' => ['Primeras letras', 'Pistas de vocabulario', 'Rescate de palabras', 'Palabras largas', 'Vocabulario de exploración'],
        'reading-story' => ['Construye palabras', 'Vocabulario y relatos', 'Orden de los hechos', 'Comprensión escrita', 'Lectura e inferencias'],
    ];

    public static function mode(string $game, int $level): string
    {
        return self::MODES[$game][intdiv($level - 1, 10)];
    }

    private const OBJECTS = ['flor', 'hoja', 'luna', 'estrella', 'árbol', 'nube', 'montaña', 'mariposa', 'sol', 'hongo', 'bellota', 'gota'];
    private const STORIES = [
        [
            ['Lina puso una semilla en una maceta. Después regó la tierra. Días más tarde salió un brote.', '¿Qué puso Lina en la maceta?', ['una semilla', 'semilla'], ['Puso una semilla', 'Regó la tierra', 'Apareció un brote'], 'Un brote es el comienzo visible del crecimiento de una planta.'],
            ['Tomás vio un charco junto al camino. Buscó una piedra plana y cruzó sin mojarse.', '¿Qué usó Tomás para cruzar?', ['una piedra', 'piedra', 'una piedra plana', 'piedra plana'], ['Vio el charco', 'Buscó una piedra', 'Cruzó'], 'Un charco se forma cuando el agua se queda en una parte baja del terreno.'],
            ['Maya escuchó un ruido en el jardín. Se acercó despacio y vio un pájaro entre las hojas.', '¿Dónde estaba el pájaro?', ['entre las hojas', 'en las hojas', 'en el jardin'], ['Escuchó un ruido', 'Se acercó despacio', 'Vio el pájaro'], 'Algunas aves se resguardan entre las hojas de los árboles.'],
            ['Nico dejó una taza con agua junto a una ventana. Al mediodía movió la taza a la sombra.', '¿A dónde movió la taza?', ['a la sombra', 'la sombra', 'sombra'], ['Dejó la taza junto a la ventana', 'Llegó el mediodía', 'Movió la taza'], 'La sombra aparece cuando un objeto bloquea parte de la luz.'],
        ],
        [
            ['Las luces del patio seguían encendidas cuando salió el último grupo. Rita revisó el interruptor y dejó una nota para que al día siguiente cerraran el patio juntos.', '¿Qué dejó Rita para el siguiente grupo?', ['una nota', 'nota', 'un mensaje'], ['Salió el último grupo', 'Rita revisó el interruptor', 'Rita dejó una nota'], 'Una nota útil indica qué pasó y cuál es el acuerdo siguiente.'],
            ['El equipo puso dos macetas iguales junto a ventanas distintas. Durante una semana anotó la luz de cada lugar y luego comparó sus observaciones.', '¿Qué registró el equipo durante la semana?', ['la luz', 'luz', 'la luz de cada lugar', 'la cantidad de luz'], ['Ubicó las macetas', 'Registró la luz', 'Comparó las observaciones'], 'Comparar observaciones requiere registrar lo que cambia y lo que se mantiene igual.'],
            ['Dani leyó el plano del museo antes de entrar. Vio dos entradas y eligió la que estaba junto a la sala de fósiles para encontrarla pronto.', '¿Qué quería encontrar Dani?', ['la sala de fosiles', 'sala de fosiles', 'los fosiles'], ['Leyó el plano', 'Vio las dos entradas', 'Eligió la ruta'], 'Un plano representa un espacio desde arriba y ayuda a orientarse.'],
            ['El grupo recogió hojas de formas diferentes. Antes de dibujarlas, organizó las hojas por bordes lisos o dentados.', '¿Qué parte de las hojas observó el grupo para clasificarlas?', ['los bordes', 'bordes', 'el borde'], ['Recogió las hojas', 'Las clasificó por su borde', 'Las dibujó'], 'La forma del borde de una hoja es una pista para comparar plantas.'],
        ],
        [
            ['En la biblioteca, el equipo evaluó dos fuentes. Una narraba una experiencia personal, mientras que la otra explicaba qué datos había medido. Para su informe eligieron la fuente que podían comprobar.', '¿Qué tipo de fuente eligió el equipo?', ['la que podia comprobar', 'la que podian comprobar', 'la verificable', 'la que explicaba los datos', 'la que habia medido datos', 'la segunda'], ['Reunieron dos fuentes', 'Revisaron de dónde salían las afirmaciones', 'Eligieron una fuente verificable'], 'Verificable significa que otras personas pueden comprobar cómo se obtuvo la información.'],
            ['Inés diseñó una ruta que admitía ruedas. El recorrido era más largo, pero evitaba los escalones que impedían el paso. El grupo probó la ruta antes de decidir.', '¿Qué obstáculo evitaba la ruta?', ['los escalones', 'escalones', 'las escaleras', 'escaleras'], ['Diseñó la ruta', 'El grupo probó el recorrido', 'El grupo tomó una decisión'], 'La accesibilidad parte de identificar y eliminar barreras en el entorno.'],
            ['Dos grupos midieron el ruido del recreo en horarios distintos. La primera comparación mostró lecturas diferentes. Para entender mejor la causa, propusieron repetir la medición a la misma hora.', '¿Qué condición decidieron igualar?', ['la hora', 'hora', 'el horario', 'el momento de la medicion'], ['Midieron en horarios distintos', 'Compararon las lecturas', 'Acordaron repetir la medición'], 'Controlar una condición ayuda a distinguir explicaciones alternativas.'],
            ['Una encuesta preguntó por el uso del transporte a la salida de una estación. El informe dijo que la mayoría usaba el tren. Julia advirtió que entrevistar allí podía dejar fuera a quienes viajan en otros medios.', '¿A qué personas podía dejar fuera la encuesta?', ['quienes viajan en otros medios', 'quienes no usan el tren', 'los que no usan el tren', 'a quienes viajan en otros medios'], ['Se aplicó la encuesta', 'Se publicó el resultado', 'Julia señaló una limitación'], 'El lugar donde se recoge una muestra puede influir en a quién representa.'],
        ],
    ];

    public function build(string $game, int $level, string $stage, int $seed, ?int $rounds = null, ?int $width = null): array
    {
        $stageIndex = array_search($stage, array_keys(StudentExperience::STAGES), true);
        if ($stageIndex === false || !isset(EducationalLevels::MODES[$game]) || $level < 1 || $level > EducationalLevels::MAX_LEVEL) {
            throw new \InvalidArgumentException('Configuración de nivel inválida.');
        }
        $random = new Randomizer(new Mt19937($seed));
        $rounds ??= in_array($game, ['memory-pairs', 'word-search', 'spot-differences'], true)
            ? 2 + intdiv($level - 1, 25) : 4 + intdiv($level - 1, 10);
        $width ??= min(8, 3 + $stageIndex + intdiv($level - 1, 12));

        return array_map(fn ($index) => match ($game) {
            'memory-pairs' => $this->memory($width, $random),
            'word-search' => $this->search($level, $stageIndex, $width, $random),
            'spot-differences' => ($level === 1 && $index === 0 ? IllustratedDifferences::board($stage, $random) : null)
                ?? $this->differences($level, $width, $random),
            'word-guess' => $this->guess($level, $stageIndex, $index, $random),
            'attention-dogs' => $this->attention($level, $width, $random),
            'reading-story' => $this->reading($level, $stageIndex, $index, $random),
        }, range(0, $rounds - 1));
    }

    private function memory(int $width, Randomizer $random): array
    {
        $faces = array_slice($random->shuffleArray(self::OBJECTS), 0, max(2, $width - 1));

        return ['type' => 'memory', 'prompt' => 'Recuerda los dibujos y reúne las parejas.',
            'hint' => 'Prueba a nombrar el dibujo y recordar dónde lo viste.', 'deck' => $random->shuffleArray([...$faces, ...$faces])];
    }

    private function search(int $level, int $stage, int $width, Randomizer $random): array
    {
        $words = array_slice($random->shuffleArray(AdditionalEducationalGames::WORDS[$stage]), 0, min(4, $width - 1));
        $size = max(6 + intdiv($level - 1, 17), ...array_map(mb_strlen(...), array_column($words, 0)));
        $grid = array_fill(0, $size * $size, null);
        $directions = [[0, 1]];
        if ($level >= 11 - $stage * 2) {
            $directions[] = [1, 0];
        }
        if ($level >= 23 - $stage * 3) {
            $directions[] = [1, 1];
            $directions[] = [1, -1];
        }
        $placed = [];
        foreach ($words as $index => [$word, $fact]) {
            $letters = mb_str_split($word);
            $route = [];
            $order = array_values(array_unique([$index % count($directions), ...array_keys($directions)]));
            foreach ($order as $direction) {
                [$dr, $dc] = $directions[$direction];
                foreach ($random->shuffleArray(range(0, count($grid) - 1)) as $start) {
                    $path = self::line($size, $start, $start + (count($letters) - 1) * ($dr * $size + $dc));
                    if (count($path) !== count($letters) || $path[1] - $path[0] !== $dr * $size + $dc) {
                        continue;
                    }
                    $fits = true;
                    foreach ($path as $i => $position) {
                        $fits = $fits && ($grid[$position] === null || $grid[$position] === $letters[$i]);
                    }
                    if ($fits) {
                        $route = $path;
                        break 2;
                    }
                }
            }
            if (!$route) {
                // A reserved row for each word guarantees that dense boards remain playable.
                $grid = array_fill(0, $size * $size, null);
                $placed = [];
                foreach ($words as $row => [$fallback, $explanation]) {
                    $line = range($row * $size, $row * $size + mb_strlen($fallback) - 1);
                    foreach (mb_str_split($fallback) as $i => $letter) {
                        $grid[$line[$i]] = $letter;
                    }
                    $placed[$fallback] = ['path' => $line, 'fact' => $explanation];
                }
                break;
            }
            foreach ($route as $i => $position) {
                $grid[$position] = $letters[$i];
            }
            $placed[$word] = ['path' => $route, 'fact' => $fact];
        }
        $grid = array_map(fn ($cell) => $cell ?? chr($random->getInt(65, 90)), $grid);

        return ['type' => 'search', 'prompt' => 'Encuentra todas las palabras del tablero.',
            'hint' => 'Busca la primera letra y recorre una línea. También puedes elegir el inicio y el final.',
            'grid' => $grid, 'size' => $size, 'directions' => $directions, 'words' => $placed];
    }

    public static function line(int $size, int $start, int $end): array
    {
        if ($start < 0 || $end < 0 || $start >= $size * $size || $end >= $size * $size) {
            return [];
        }
        $row = intdiv($end, $size) - intdiv($start, $size);
        $col = $end % $size - $start % $size;
        if ($row && $col && abs($row) !== abs($col)) {
            return [];
        }
        $distance = max(abs($row), abs($col));
        $jump = ($row <=> 0) * $size + ($col <=> 0);

        return array_map(fn ($i) => $start + $i * $jump, range(0, $distance));
    }

    private function differences(int $level, int $width, Randomizer $random): array
    {
        $scene = array_slice($random->shuffleArray(self::OBJECTS), 0, min(10, $width + 3));
        $other = $scene;
        $targets = array_slice($random->shuffleArray(array_keys($scene)), 0, 2 + intdiv($level - 1, 20));
        foreach ($targets as $index => $position) {
            $other[$position] = $index % 2 === 0 ? 'vacío' : $random->shuffleArray(array_values(array_diff(self::OBJECTS, [$scene[$position]])))[0];
        }

        return ['type' => 'differences', 'prompt' => 'Encuentra los cambios en el jardín. Pulsa en cualquiera de las dos escenas.',
            'hint' => 'Compara primero el cielo y después el suelo.', 'scenes' => [$scene, $other], 'targets' => $targets];
    }

    private function guess(int $level, int $stage, int $index, Randomizer $random): array
    {
        $vocabulary = AdditionalEducationalGames::WORDS[$stage];
        [$word, $fact] = $vocabulary[($index + $random->getInt(0, 5)) % count($vocabulary)];
        $letters = mb_str_split($word);

        return ['type' => 'guess', 'prompt' => $fact, 'hint' => 'Piensa qué palabra encaja con la definición. Puedes utilizar las vocales, incluidas las que llevan tilde.',
            'word' => $word, 'visible' => $level < 16 ? [$letters[0]] : [], 'limit' => $level < 31 ? 6 : 5,
            'review' => 'La palabra es «'.$word.'». '.$fact];
    }

    private function attention(int $level, int $width, Randomizer $random): array
    {
        $pool = $random->shuffleArray(self::OBJECTS);
        if ($level >= 21 && $level <= 40) {
            $sequence = $level <= 30 ? [$pool[0], $pool[1], $pool[0], $pool[1]] : array_slice($pool, 0, 3 + (int) ($level >= 36));

            return ['type' => 'sequence', 'prompt' => $level <= 30 ? 'Continúa este patrón con dos elementos.' : 'Observa el orden. Luego reconstruye la secuencia.',
                'hint' => 'Fíjate en el primer elemento y avanza de uno en uno.', 'tiles' => array_slice($pool, 0, max($width, count(array_unique($sequence)))),
                'pattern' => $sequence, 'observe' => $level >= 31, 'goal' => $level <= 30 ? array_slice($sequence, 0, 2) : $sequence];
        }
        $targets = $level > 40 ? [$pool[0], $pool[1], $pool[2]] : [$pool[0]];
        $field = array_slice($pool, 0, min(count($pool), $width + 3));
        $field = $random->shuffleArray($level === 1 ? $field : [...$field, ...$targets]);
        $positions = array_keys(array_intersect($field, $targets));

        return ['type' => 'hunt', 'prompt' => 'Toca cada dibujo que coincida con el objetivo.',
            'hint' => 'Recorre el tablero por filas. Las coincidencias quedan marcadas.', 'symbols' => $targets, 'field' => $field, 'targets' => $positions];
    }

    private function reading(int $level, int $stage, int $index, Randomizer $random): array
    {
        [$word, $fact] = AdditionalEducationalGames::WORDS[$stage][($level + $index) % 6];
        [$story, $question, $answers, $events, $note] = self::STORIES[$stage][($level + $index) % count(self::STORIES[$stage])];
        if ($level <= 10 || ($level <= 20 && $index % 2 === 0)) {
            $letters = mb_str_split($word);
            $tiles = $random->shuffleArray($letters);
            if ($tiles === $letters) {
                $tiles = array_reverse($tiles);
            }

            return ['type' => 'sequence', 'prompt' => 'Construye la palabra de la definición.', 'passage' => $fact,
                'hint' => 'Lee la definición completa y prueba a pronunciar cada parte.', 'tiles' => $tiles,
                'consume' => true, 'goal' => $letters, 'review' => '«'.$word.'». '.$fact];
        }
        if ($level <= 30 || $index % 2 === 0) {
            return ['type' => 'sequence', 'prompt' => 'Reconstruye el orden del relato.', 'passage' => $story,
                'hint' => 'Busca primero qué pasó al comienzo.', 'tiles' => $random->shuffleArray($events),
                'consume' => true, 'goal' => $events, 'review' => $note];
        }

        return ['type' => 'text', 'prompt' => $question, 'passage' => $story, 'answers' => $answers,
            'hint' => 'Vuelve al texto y escribe la idea con tus palabras.', 'review' => $note, 'example' => $answers[0]];
    }

    public function fromRevision(array $cards): array
    {
        return array_map(fn ($card) => ['type' => 'text', 'prompt' => $card['prompt'], 'passage' => $card['preview'] ?? null,
            'reference' => $card['options'], 'observe' => !empty($card['preview']),
            'answers' => [$card['options'][$card['answer']]], 'hint' => 'Lee la consigna y escribe la idea central.',
            'example' => $card['options'][$card['answer']]], $cards);
    }
}
