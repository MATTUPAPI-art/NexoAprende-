<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class QuestionnaireImageService
{
    public const MAX_FILE_SIZE = 5 * 1024 * 1024;

    public const MAX_DIMENSION = 1280;

    public const MAX_SOURCE_PIXELS = 12000000;

    public const QUALITY = 80;

    public function store(UploadedFile $file): string
    {
        if (!$file->isValid()) {
            $this->invalidImage('La imagen no se recibió correctamente.');
        }

        if ($file->getSize() > self::MAX_FILE_SIZE) {
            $this->invalidImage('La imagen no puede superar los 5 MB.');
        }

        $sourcePath = $file->getRealPath();

        if (!$sourcePath) {
            $this->invalidImage('No se pudo acceder a la imagen.');
        }

        $information = @getimagesize($sourcePath);

        if ($information === false) {
            $this->invalidImage('El archivo no es una imagen válida.');
        }

        [$width, $height, $type] = $information;

        if (
            $width < 1 ||
            $height < 1 ||
            ($width * $height) > self::MAX_SOURCE_PIXELS
        ) {
            $this->invalidImage(
                'La imagen supera las dimensiones permitidas.'
            );
        }

        $source = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($sourcePath),
            IMAGETYPE_PNG => @imagecreatefrompng($sourcePath),
            IMAGETYPE_WEBP => @imagecreatefromwebp($sourcePath),
            default => false,
        };

        if ($source === false) {
            $this->invalidImage(
                'Utiliza una imagen JPG, PNG o WebP válida.'
            );
        }

        try {
            $scale = min(
                1,
                self::MAX_DIMENSION / max($width, $height)
            );

            $newWidth = max(1, (int) round($width * $scale));
            $newHeight = max(1, (int) round($height * $scale));

            $optimized = imagecreatetruecolor(
                $newWidth,
                $newHeight
            );

            if ($optimized === false) {
                $this->invalidImage(
                    'No se pudo preparar la imagen.'
                );
            }

            imagealphablending($optimized, false);
            imagesavealpha($optimized, true);

            $transparent = imagecolorallocatealpha(
                $optimized,
                0,
                0,
                0,
                127
            );

            imagefill($optimized, 0, 0, $transparent);

            $resampled = imagecopyresampled(
                $optimized,
                $source,
                0,
                0,
                0,
                0,
                $newWidth,
                $newHeight,
                $width,
                $height
            );

            if (!$resampled) {
                $this->invalidImage(
                    'No se pudo redimensionar la imagen.'
                );
            }

            ob_start();

            try {
                $encoded = imagewebp(
                    $optimized,
                    null,
                    self::QUALITY
                );

                $contents = ob_get_contents();
            } finally {
                ob_end_clean();
            }

            if (
                !$encoded ||
                !is_string($contents) ||
                $contents === ''
            ) {
                $this->invalidImage(
                    'No se pudo optimizar la imagen.'
                );
            }

            $path = 'questionnaires/images/'
                . Str::uuid()
                . '.webp';

            $stored = Storage::disk('local')->put(
                $path,
                $contents
            );

            if (!$stored) {
                $this->invalidImage(
                    'No se pudo guardar la imagen.'
                );
            }

            return $path;
        } finally {
            unset($source, $optimized);
        }
    }

    public function delete(?string $path): void
    {
        if (
            filled($path) &&
            preg_match(
                '#^questionnaires/images/[a-f0-9-]{36}\.webp$#D',
                $path
            )
        ) {
            Storage::disk('local')->delete($path);
        }
    }

    private function invalidImage(string $message): never
    {
        throw ValidationException::withMessages([
            'image' => $message,
        ]);
    }
}
