<?php

namespace App\Services;

use Random\Randomizer;

class IllustratedDifferences
{
    public static function configured(): bool
    {
        return is_file(resource_path('lumina/differences/solutions.json'))
            && is_file(resource_path('lumina/differences/comparisons.json'));
    }

    public static function board(string $stage, Randomizer $random): ?array
    {
        $data = once(function (): array {
            if (!self::configured()) {
                return [[], []];
            }

            return [
                json_decode(file_get_contents(resource_path('lumina/differences/solutions.json')), true, flags: JSON_THROW_ON_ERROR),
                json_decode(file_get_contents(resource_path('lumina/differences/comparisons.json')), true, flags: JSON_THROW_ON_ERROR),
            ];
        });
        [$pairs, $comparisons] = $data;
        foreach ($pairs as $pair) {
            if ($pair['stage'] !== $stage) {
                continue;
            }
            $asset = 'differences-'.$pair['id'];
            $images = ['a' => LuminaAssets::path($asset, 'a'), 'b' => LuminaAssets::path($asset, 'b')];
            if ($images !== ['a' => $pair['image_a'], 'b' => $pair['image_b']]) {
                return null;
            }
            $cards = [];
            foreach ($pair['changes'] as $change) {
                $cards[] = ['name' => $change['accessible_name'], 'comparison' => $change['alternative_comparison'], 'change' => $change['id']];
            }
            if (empty($comparisons[$pair['id']])) {
                return null;
            }
            foreach ($comparisons[$pair['id']] as $name => $description) {
                $cards[] = ['name' => $name, 'comparison' => ['a' => $description, 'b' => $description], 'change' => null];
            }

            return ['type' => 'illustrated-differences', 'prompt' => $pair['title'],
                'hint' => 'Compara las escenas por partes. En la comparación por texto puedes revisar un objeto cada vez.',
                'images' => $images, 'width' => $pair['width'], 'height' => $pair['height'],
                'content' => $pair['content_rect'], 'changes' => $pair['changes'], 'candidates' => $random->shuffleArray($cards)];
        }

        return null;
    }

    public static function publicBoard(array $board, array $state): array
    {
        $selected = $state['inspection'] ?? null;

        return [
            'images' => array_map(fn ($path) => asset($path), $board['images']),
            'width' => $board['width'], 'height' => $board['height'],
            'targetCount' => count($board['changes']), 'foundCount' => count($state['matches']),
            'markers' => array_values($state['markers'] ?? []),
            'candidates' => array_map(fn ($candidate) => [
                'name' => $candidate['name'], 'found' => in_array($candidate['change'], $state['matches'], true),
            ], $board['candidates']),
            'comparison' => $selected === null ? null : ['index' => $selected] + $board['candidates'][$selected]['comparison'],
        ];
    }

    public static function play(array $board, array &$state, array $input): void
    {
        $action = $input['action'];
        if (in_array($action, ['inspect', 'identify'], true)) {
            abort_unless(isset($input['cell']) && isset($board['candidates'][(int) $input['cell']]), 422);
            $index = (int) $input['cell'];
            if ($action === 'inspect') {
                $state['inspection'] = $index;

                return;
            }
            abort_unless(($state['inspection'] ?? null) === $index, 422);
            $id = $board['candidates'][$index]['change'];
            $state['inspection'] = null;
            self::record($board, $state, $id);

            return;
        }

        abort_unless($action === 'locate' && isset($input['scene'], $input['x'], $input['y']), 422);
        $scene = $input['scene'];
        $x = (float) $input['x'];
        $y = (float) $input['y'];
        $frame = $board['content'];
        if ($x < $frame['x'] / $board['width'] || $x > ($frame['x'] + $frame['width']) / $board['width']
            || $y < $frame['y'] / $board['height'] || $y > ($frame['y'] + $frame['height']) / $board['height']) {
            $state['notice'] = 'Pulsa dentro de la ilustración, sin contar las bandas.';

            return;
        }
        $closest = null;
        $distance = INF;
        foreach ($board['changes'] as $change) {
            $polygon = $change['polygon_'.$scene];
            if (self::contains($polygon, $x, $y)) {
                $centerX = array_sum(array_column($polygon, 0)) / count($polygon);
                $centerY = array_sum(array_column($polygon, 1)) / count($polygon);
                $distanceToCenter = hypot(($x - $centerX) * $board['width'], ($y - $centerY) * $board['height']);
                if ($distanceToCenter < $distance) {
                    $closest = $change;
                    $distance = $distanceToCenter;
                }
            }
        }
        $id = $closest['id'] ?? null;
        if ($id !== null && !isset($state['markers'][$id])) {
            $scenes = array_values(array_filter(['a', 'b'], fn ($side) => self::contains($closest['polygon_'.$side], $x, $y)));
            $state['markers'][$id] = ['x' => $x, 'y' => $y, 'scenes' => $scenes];
        }
        self::record($board, $state, $id);
    }

    private static function record(array $board, array &$state, ?string $id): void
    {
        if ($id === null) {
            $state['mistakes']++;
            $state['notice'] = 'Ahí no hay un cambio. Puedes seguir comparando.';
        } elseif (in_array($id, $state['matches'], true)) {
            $state['notice'] = 'Ya encontraste ese cambio.';
        } else {
            $state['matches'][] = $id;
            $state['notice'] = 'Encontraste un cambio.';
            if (count($state['matches']) === count($board['changes'])) {
                $state['outcome'] = true;
            }
        }
    }

    private static function contains(array $polygon, float $x, float $y): bool
    {
        $inside = false;
        for ($i = 0, $j = count($polygon) - 1; $i < count($polygon); $j = $i++) {
            [$ax, $ay] = $polygon[$i];
            [$bx, $by] = $polygon[$j];
            $cross = ($x - $ax) * ($by - $ay) - ($y - $ay) * ($bx - $ax);
            if (abs($cross) < 1e-9 && $x >= min($ax, $bx) && $x <= max($ax, $bx)
                && $y >= min($ay, $by) && $y <= max($ay, $by)) {
                return true;
            }
            if (($ay > $y) !== ($by > $y) && $x < ($bx - $ax) * ($y - $ay) / ($by - $ay) + $ax) {
                $inside = !$inside;
            }
        }

        return $inside;
    }
}
