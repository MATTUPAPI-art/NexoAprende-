<?php

namespace App\Services;

class LuminaAssets
{
    public static function path(string $id, string $variant = 'full'): ?string
    {
        $manifest = once(function (): array {
            $file = public_path('assets/lumina/manifest.json');

            return is_file($file) ? (json_decode(file_get_contents($file), true) ?? []) : [];
        });
        foreach ($manifest as $entry) {
            if (($entry['id'] ?? null) !== $id || ($entry['variant'] ?? null) !== $variant) {
                continue;
            }
            $path = $entry['path'] ?? '';

            return is_string($path) && preg_match('~^assets/lumina/(?:[a-z0-9_-]+/)*[a-z0-9_-]+\.(?:png|webp|mp4)$~D', $path)
                && is_file(public_path($path)) ? $path : null;
        }

        return null;
    }
}
