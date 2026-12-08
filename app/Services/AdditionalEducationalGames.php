<?php

namespace App\Services;

use Random\Randomizer;

class AdditionalEducationalGames
{
    private const WORDS = [
        [['LUNA', 'Satélite natural de la Tierra.'], ['RÍO', 'Corriente de agua que fluye por un cauce.'], ['ABEJA', 'Insecto que ayuda a polinizar muchas flores.'], ['NUBE', 'Conjunto de gotitas de agua o cristales de hielo.'], ['TREN', 'Vehículo que viaja sobre rieles.'], ['FLOR', 'Parte de muchas plantas que participa en su reproducción.']],
        [['ÓRBITA', 'Camino que sigue un objeto alrededor de otro.'], ['SEMILLA', 'Puede originar una planta si encuentra condiciones adecuadas.'], ['BRÚJULA', 'Instrumento que permite orientarse.'], ['ARRECIFE', 'Estructura marina que puede albergar gran diversidad.'], ['VOLCÁN', 'Abertura por donde pueden salir gases y magma.'], ['FÓSIL', 'Resto o huella de un organismo del pasado.']],
        [['ECOSISTEMA', 'Comunidad de organismos y el medio con que interactúan.'], ['ATMÓSFERA', 'Capa de gases que rodea un cuerpo celeste.'], ['ARCHIPIÉLAGO', 'Conjunto de islas próximas.'], ['TELESCOPIO', 'Instrumento para observar objetos distantes.'], ['SIMETRÍA', 'Correspondencia entre partes respecto de un eje, punto o plano.'], ['BIODIVERSIDAD', 'Variedad de seres vivos y sus relaciones en un entorno.']],
    ];

    private const GLYPHS = ['●', '▲', '■', '◆', '✚', '★', '☾', '⬟', '○', '△', '□', '◇'];

    public function card(string $game, int $level, int $stage, int $step, Randomizer $random): array
    {
        [$word, $fact] = self::WORDS[$stage][($level + $step + $random->getInt(0, 2)) % 6];
        return match ($game) {
            'word-search' => $this->search($word, $fact, $level, $stage, $random),
            'spot-differences' => $this->differences($level, $stage, $random),
            'word-guess' => $this->guess($word, $fact, $level, $random),
        };
    }

    private function search(string $word, string $fact, int $level, int $stage, Randomizer $rng): array
    {
        $letters = mb_str_split($word);
        $size = max(count($letters), min(9, 4 + $stage + intdiv($level - 1, 10)));
        // Alphabet disjoint from the target letters avoids an accidental second match.
        $alphabet = array_values(array_diff(str_split('ABCDEFGHIJKLMNOPQRSTUVWXYZ'), $letters));
        $grid = array_fill(0, $size, []);
        foreach ($grid as &$row) {
            for ($x = 0; $x < $size; $x++) $row[] = $alphabet[$rng->getInt(0, count($alphabet) - 1)];
        }
        unset($row);
        $directions = [[0, 1]];
        if ($level >= 21) $directions[] = [1, 0];
        if ($level >= 31) $directions[] = [0, -1];
        if ($level >= 41) $directions[] = [1, 1];
        [$dr, $dc] = $directions[$rng->getInt(0, count($directions) - 1)];
        $length = count($letters) - 1;
        $r = $rng->getInt(0, $size - 1 - $dr * $length);
        $c = $rng->getInt($dc === -1 ? $length : 0, $size - 1 - max(0, $dc) * $length);
        foreach ($letters as $i => $letter) $grid[$r + $i * $dr][$c + $i * $dc] = $letter;
        $coordinate = fn (int $row, int $col) => 'Fila '.($row + 1).', columna '.($col + 1);
        $answer = $coordinate($r, $c);
        $choices = [$answer];
        for ($i = 1; $i < min(6, 3 + $stage + intdiv($level, 25)); $i++) {
            $position = ($r * $size + $c + $i * ($size + 1)) % ($size * $size);
            $choices[] = $coordinate(intdiv($position, $size), $position % $size);
        }

        return $this->result('¿Dónde empieza «'.$word.'»?', $choices, $answer, $fact, $rng) + ['boards' => [$grid]];
    }

    private function differences(int $level, int $stage, Randomizer $rng): array
    {
        $width = min(6, 3 + $stage + intdiv($level, 20));
        $height = 2 + intdiv($level - 1, 15);
        $base = [];
        for ($i = 0; $i < $height; $i++) {
            for ($j = 0; $j < $width; $j++) $base[$i][$j] = self::GLYPHS[$rng->getInt(0, ($level >= 31 ? 11 : 7))];
        }
        $second = $base;
        $r = $rng->getInt(0, $height - 1);
        $c = $rng->getInt(0, $width - 1);
        $second[$r][$c] = self::GLYPHS[(array_search($base[$r][$c], self::GLYPHS, true) + ($level >= 31 ? 6 : 1)) % 12];
        $coordinate = fn (int $row, int $col) => 'Fila '.($row + 1).', columna '.($col + 1);
        $answer = $coordinate($r, $c);
        $choices = [$answer];
        for ($i = 1; $i < min(6, $height * $width); $i++) {
            $position = ($r * $width + $c + $i) % ($height * $width);
            $choices[] = $coordinate(intdiv($position, $width), $position % $width);
        }

        return $this->result('¿En qué casilla cambiaron los dos tableros?', $choices, $answer, 'Revisa una fila a la vez y compara la misma columna en ambos tableros.', $rng) + ['boards' => [$base, $second]];
    }

    private function guess(string $word, string $fact, int $level, Randomizer $rng): array
    {
        $letters = mb_str_split($word);
        $bank = array_values(array_unique($letters));
        $missing = array_slice($rng->shuffleArray($bank), 0, min(count($bank) - 1, 1 + intdiv($level - 1, 9)));
        $choices = array_values(array_diff(mb_str_split('ABCDEFGHIJKLMNÑOPQRSTUVWXYZÁÉÍÓÚ'), $missing));

        return $this->result($fact.' Adivina las letras ocultas.', [$missing[0], ...array_slice($rng->shuffleArray($choices), 0, 3)],
            $missing[0], 'Piensa en la definición, pronuncia la palabra y prueba sus letras. Incluye tildes cuando correspondan.', $rng)
            + ['hidden_word' => ['letters' => $letters, 'missing' => $missing, 'guesses' => [], 'limit' => $level >= 31 ? 4 : 5]];
    }

    private function result(string $prompt, array $choices, string $answer, string $hint, Randomizer $rng): array
    {
        $options = $rng->shuffleArray(array_values(array_unique($choices)));

        return ['prompt' => $prompt, 'options' => $options, 'answer' => array_search($answer, $options, true), 'hint' => $hint, 'preview' => null];
    }
}
