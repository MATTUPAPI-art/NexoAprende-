<?php

namespace App\Services;

use App\Models\EducationalGameAttempt;
use Illuminate\Support\Str;

class InteractiveGames
{
    public const VERSION = 3;

    public static function publicRound(EducationalGameAttempt $run, bool $flash = false): ?array
    {
        if ($run->finished_at || !isset($run->cards[$run->step])) {
            return null;
        }
        $card = $run->cards[$run->step];
        $state = self::state($card);
        $done = $state['outcome'] !== null;
        $base = ['step' => $run->step, 'total' => count($run->cards), 'turn' => $state['turn'],
            'type' => $card['type'], 'prompt' => $card['prompt'], 'passage' => ($card['observe'] ?? false) && $state['observed'] ? null : ($card['passage'] ?? null),
            'hint' => $state['hinted'] ? $card['hint'] : null, 'done' => $done, 'success' => $state['outcome'],
            'mistakes' => $state['mistakes'], 'notice' => $state['notice']];
        if ($done) {
            $base['review'] = $card['review'] ?? null;
            $base['example'] = $card['example'] ?? null;
        }

        return $base + match ($card['type']) {
            'memory' => self::memoryView($card, $state, $flash),
            'search' => ['grid' => $card['grid'], 'size' => $card['size'], 'words' => array_keys($card['words']),
                'foundWords' => $state['matches']],
            'differences' => ['scenes' => $card['scenes'], 'matched' => $state['matches'], 'targetCount' => count($card['targets'])],
            'illustrated-differences' => IllustratedDifferences::publicBoard($card, $state),
            'guess' => ['masked' => self::masked($card, $state), 'used' => $state['letters'],
                'remaining' => max(0, $card['limit'] - $state['mistakes'])],
            'hunt' => ['symbols' => $card['symbols'], 'field' => $card['field'], 'matched' => $state['matches'],
                'targetCount' => count($card['targets'])],
            'sequence' => ['tiles' => $card['tiles'], 'chosen' => $state['matches'], 'length' => count($card['goal']),
                'consume' => $card['consume'] ?? false, 'pattern' => ($card['observe'] ?? false) && $state['observed'] ? [] : ($card['pattern'] ?? []),
                'observing' => ($card['observe'] ?? false) && !$state['observed']],
            'text' => ['observing' => ($card['observe'] ?? false) && !$state['observed'], 'reference' => $card['reference'] ?? []],
        };
    }

    public static function patch(EducationalGameAttempt $run, array $input): array
    {
        $cards = $run->cards;
        $card = $cards[$run->step];
        $state = self::state($card);
        $action = $input['action'];
        abort_unless(isset($input['turn']) && (int) $input['turn'] === $state['turn'], 409, 'El desafío cambió. Actualiza la partida.');
        if ($action === 'next') {
            abort_if($state['outcome'] === null, 422);

            return ['step' => $run->step + 1, 'correct' => $run->correct + (int) $state['outcome']];
        }
        abort_if($state['outcome'] !== null, 422);
        $oldHint = $state['hinted'];
        $state['flash'] = [];
        $state['notice'] = null;
        $state['turn']++;
        if ($action === 'hint') {
            $state['hinted'] = true;
        } elseif ($action === 'skip') {
            $state['outcome'] = false;
            $state['mistakes'] = max(1, $state['mistakes']);
            $state['notice'] = 'Puedes volver a practicar este nivel cuando quieras.';
        } elseif (($card['observe'] ?? false) && !$state['observed']) {
            abort_unless($action === 'observe', 422);
            $state['observed'] = true;
        } else {
            match ($card['type']) {
                'memory' => self::flip($card, $state, $input),
                'search' => self::findWord($card, $state, $input),
                'differences', 'hunt' => self::point($card, $state, $input),
                'illustrated-differences' => IllustratedDifferences::play($card, $state, $input),
                'guess' => self::guess($card, $state, $input),
                'sequence' => self::sequence($card, $state, $input),
                'text' => self::written($card, $state, $input),
            };
        }
        $cards[$run->step]['state'] = $state;

        return ['cards' => $cards, 'hints' => $run->hints + (int) (!$oldHint && $state['hinted'])];
    }

    public static function errors(EducationalGameAttempt $run): int
    {
        return array_sum(array_map(fn ($card) => $card['state']['mistakes'] ?? 0, $run->cards));
    }

    private static function state(array $card): array
    {
        return ($card['state'] ?? []) + ['turn' => 0, 'matches' => [], 'picked' => null, 'letters' => [],
            'flash' => [], 'mistakes' => 0, 'observed' => false, 'hinted' => false, 'outcome' => null, 'notice' => null];
    }

    private static function memoryView(array $card, array $state, bool $flash): array
    {
        $visible = array_merge($state['matches'], $state['picked'] === null ? [] : [$state['picked']], $flash ? $state['flash'] : []);

        return ['faces' => array_map(fn ($index) => in_array($index, $visible, true) ? $card['deck'][$index] : null, array_keys($card['deck'])),
            'matched' => $state['matches'], 'picked' => $state['picked'], 'flash' => $flash ? $state['flash'] : []];
    }

    private static function flip(array $card, array &$state, array $input): void
    {
        $cell = self::cell($input, $card['deck']);
        if (in_array($cell, $state['matches'], true) || $cell === $state['picked']) {
            return;
        }
        if ($state['picked'] === null) {
            $state['picked'] = $cell;
            return;
        }
        $pair = [$state['picked'], $cell];
        $state['picked'] = null;
        if ($card['deck'][$pair[0]] === $card['deck'][$pair[1]]) {
            array_push($state['matches'], ...$pair);
            $state['notice'] = 'Encontraste una pareja.';
            if (count($state['matches']) === count($card['deck'])) {
                $state['outcome'] = true;
            }
        } else {
            $state['flash'] = $pair;
            self::miss($state, 'Esas cartas son diferentes. Se volverán a ocultar.');
        }
    }

    private static function findWord(array $card, array &$state, array $input): void
    {
        abort_unless($input['action'] === 'connect' && isset($input['start'], $input['end']), 422);
        $path = InteractiveGameBoards::line($card['size'], (int) $input['start'], (int) $input['end']);
        if (count($path) < 2) {
            self::miss($state, 'Une la primera y la última letra en una línea.');
            return;
        }
        $row = intdiv($path[1], $card['size']) - intdiv($path[0], $card['size']);
        $col = $path[1] % $card['size'] - $path[0] % $card['size'];
        if (!in_array([$row, $col], $card['directions'], true) && !in_array([-$row, -$col], $card['directions'], true)) {
            self::miss($state, 'Esa dirección todavía no está habilitada en este nivel.');
            return;
        }
        $letters = array_map(fn ($cell) => $card['grid'][$cell], $path);
        $forward = implode('', $letters);
        $word = isset($card['words'][$forward]) ? $forward : implode('', array_reverse($letters));
        if (!isset($card['words'][$word])) {
            self::miss($state, 'Esa línea no forma una palabra de la lista.');
            return;
        }
        if (!isset($state['matches'][$word])) {
            $state['matches'][$word] = ['path' => $path, 'fact' => $card['words'][$word]['fact']];
            $state['notice'] = 'Encontraste «'.$word.'».';
        }
        if (count($state['matches']) === count($card['words'])) {
            $state['outcome'] = true;
        }
    }

    private static function point(array $card, array &$state, array $input): void
    {
        $cell = self::cell($input, $card['field'] ?? $card['scenes'][0]);
        if (in_array($cell, $state['matches'], true)) {
            return;
        }
        if (!in_array($cell, $card['targets'], true)) {
            self::miss($state, 'Aquí todavía no encontramos una coincidencia.');
            return;
        }
        $state['matches'][] = $cell;
        $state['notice'] = $card['type'] === 'differences' ? 'Encontraste un cambio.' : 'Encontraste una coincidencia.';
        if (count($state['matches']) === count($card['targets'])) {
            $state['outcome'] = true;
        }
    }

    private static function guess(array $card, array &$state, array $input): void
    {
        abort_unless($input['action'] === 'letter' && isset($input['letter']), 422);
        $letter = mb_strtoupper($input['letter']);
        abort_unless(in_array($letter, mb_str_split('ABCDEFGHIJKLMNÑOPQRSTUVWXYZÁÉÍÓÚÜ'), true), 422);
        if (in_array($letter, $state['letters'], true)) {
            return;
        }
        $state['letters'][] = $letter;
        if (!str_contains($card['word'], $letter)) {
            self::miss($state, 'Esa letra no aparece en la palabra.');
        }
        if (!in_array('＿', self::masked($card, $state), true)) {
            $state['outcome'] = true;
        } elseif ($state['mistakes'] >= $card['limit']) {
            $state['outcome'] = false;
        }
    }

    private static function masked(array $card, array $state): array
    {
        $visible = [...$card['visible'], ...$state['letters']];

        return array_map(fn ($letter) => in_array($letter, $visible, true) ? $letter : '＿', mb_str_split($card['word']));
    }

    private static function sequence(array $card, array &$state, array $input): void
    {
        if ($input['action'] === 'undo') {
            array_pop($state['matches']);
            return;
        }
        if ($input['action'] === 'check') {
            abort_unless(count($state['matches']) === count($card['goal']), 422);
            $values = array_map(fn ($index) => $card['tiles'][$index], $state['matches']);
            if ($values === $card['goal']) {
                $state['outcome'] = true;
            } else {
                self::miss($state, 'Prueba otro orden. Puedes retirar la última pieza.');
            }
            return;
        }
        $cell = self::cell($input, $card['tiles']);
        abort_if(count($state['matches']) >= count($card['goal'])
            || (($card['consume'] ?? false) && in_array($cell, $state['matches'], true)), 422);
        $state['matches'][] = $cell;
    }

    private static function written(array $card, array &$state, array $input): void
    {
        abort_unless($input['action'] === 'write' && isset($input['text']), 422);
        $clean = static function (string $text): string {
            $folded = trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower(Str::ascii($text))));

            return $folded !== '' ? $folded : mb_strtolower(trim($text));
        };
        if (in_array($clean($input['text']), array_map($clean, $card['answers']), true)) {
            $state['outcome'] = true;
        } else {
            self::miss($state, 'Esa respuesta no coincide con las frases previstas. Puedes reformularla o ver un ejemplo al cerrar el desafío.');
        }
    }

    private static function cell(array $input, array $items): int
    {
        abort_unless($input['action'] === 'pick' && isset($input['cell']) && array_key_exists((int) $input['cell'], $items), 422);

        return (int) $input['cell'];
    }

    private static function miss(array &$state, string $notice): void
    {
        $state['mistakes']++;
        $state['notice'] = $notice;
    }
}
