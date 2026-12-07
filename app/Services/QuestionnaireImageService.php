<?php

namespace App\Services;

use App\Models\Questionnaire;
use App\Models\QuestionnaireQuestion;
use App\Models\QuestionOption;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class QuestionnaireImageService
{
    public const MAX_FILE_SIZE = 5 * 1024 * 1024;

    public const MAX_DIMENSION = 1280;

    public const MAX_SOURCE_PIXELS = 12000000;

    public const QUALITY = 80;

    public function uploadedImage(Request $request): UploadedFile
    {
        return $request->validate([
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'image.required' => 'Selecciona una imagen.',
            'image.file' => 'No se recibió un archivo válido.',
            'image.uploaded' => 'No se pudo recibir la imagen. Comprueba que pese hasta 5 MB.',
            'image.mimes' => 'Utiliza un archivo JPG, PNG o WebP válido.',
            'image.max' => 'La imagen no puede superar los 5 MB.',
        ])['image'];
    }

    public function change(
        Questionnaire $parent,
        int $questionId,
        ?int $optionId,
        mixed $revision,
        ?UploadedFile $file,
    ): array {
        $newPath = null;

        try {
            return DB::transaction(function () use ($parent, $questionId, $optionId, $revision, $file, &$newPath): array {
                $parent = $parent->lockForMutation();
                $question = $parent->questions()->with('options')->findOrFail($questionId);
                $target = $optionId === null ? $question : $question->options->find($optionId);
                abort_if($target === null, 404);
                $parent->assertContentEditable();

                if (!is_string($revision) || !preg_match('/^[a-f0-9]{64}$/D', $revision)) {
                    throw ValidationException::withMessages(['revision' => 'Recarga el editor para confirmar la revisión de la pregunta.']);
                }

                if (!hash_equals($question->editorRevision(), $revision)) {
                    throw new HttpResponseException(response()->json([
                        'message' => 'La pregunta cambió en otra sesión. Recarga antes de cambiar su imagen.',
                    ], 409));
                }

                $previousPath = $target->image_path;
                $newPath = $file ? $this->store($file) : null;
                $target->update(['image_path' => $newPath]);
                $revision = $question->editorRevision();
                DB::afterCommit(fn () => $this->deleteIfUnreferenced($previousPath));

                return [
                    'revision' => $revision,
                    'image_version' => $newPath ? hash('sha256', $newPath) : null,
                ];
            });
        } catch (Throwable $exception) {
            $this->deleteIfUnreferenced($newPath);
            throw $exception;
        }
    }

    public function store(UploadedFile $file, bool $professionalPhoto = false): string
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

        if (!in_array($type, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            $this->invalidImage('Utiliza una imagen JPG, PNG o WebP válida.');
        }

        $bytes = @file_get_contents($sourcePath, false, null, 0, self::MAX_FILE_SIZE + 1);
        if ($bytes === false || strlen($bytes) > self::MAX_FILE_SIZE) {
            $this->invalidImage('No se pudo leer la imagen completa.');
        }

        $this->rejectAnimation($bytes, $type);
        if ($type === IMAGETYPE_JPEG && !str_ends_with($bytes, "\xFF\xD9")) {
            $this->invalidImage('El archivo JPEG está incompleto o dañado.');
        }
        $orientation = $type === IMAGETYPE_JPEG ? $this->jpegOrientation($bytes) : 1;
        unset($bytes);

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

            $optimized = $this->orient($optimized, $orientation);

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

            $path = ($professionalPhoto ? 'professional-photos/staging/' : 'questionnaires/images/')
                . Str::uuid()
                . '.webp';

            try {
                $stored = Storage::disk('local')->put($path, $contents);
            } catch (Throwable) {
                $stored = false;
            }

            if (!$stored) {
                $this->delete($path);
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
                '#^(?:questionnaires/images|professional-photos/staging)/[a-f0-9-]{36}\.webp$#D',
                $path
            )
        ) {
            try {
                if (Storage::disk('local')->delete($path)) {
                    return;
                }
            } catch (Throwable) {
                // Cleanup must not turn an already committed write into a failed response.
            }

            Log::warning('No se completó la limpieza de una imagen privada.');
        }
    }

    public function copyIndependent(?string $source): ?string
    {
        if ($source === null) {
            return null;
        }

        if (!preg_match('#^questionnaires/images/[a-f0-9-]{36}\.webp$#D', $source)) {
            $this->invalidImage('Una imagen de la pregunta no se pudo copiar.');
        }

        $destination = 'questionnaires/images/'.Str::uuid().'.webp';
        try {
            $copied = Storage::disk('local')->copy($source, $destination);
        } catch (Throwable) {
            $copied = false;
        }

        if (!$copied) {
            $this->delete($destination);
            $this->invalidImage('No se pudieron copiar todas las imágenes. La pregunta original se conservó.');
        }

        return $destination;
    }

    public function deleteIfUnreferenced(?string $path): void
    {
        if ($path === null) {
            return;
        }

        try {
            if (!QuestionnaireQuestion::where('image_path', $path)->exists() &&
                !QuestionOption::where('image_path', $path)->exists()) {
                $this->delete($path);
            }
        } catch (Throwable) {
            Log::warning('No se pudo comprobar si una imagen privada de cuestionario sigue en uso.');
        }
    }

    private function rejectAnimation(string $bytes, int $type): void
    {
        if ($type === IMAGETYPE_JPEG) {
            return;
        }

        $png = $type === IMAGETYPE_PNG;
        $end = strlen($bytes);
        if (!$png && ($end < 12 || unpack('V', $bytes, 4)[1] + 8 !== $end)) {
            $this->invalidImage('El archivo WebP está incompleto o dañado.');
        }

        $offset = $png ? 8 : 12;
        while ($offset + 8 <= $end) {
            $name = substr($bytes, $offset + ($png ? 4 : 0), 4);
            $size = unpack($png ? 'N' : 'V', $bytes, $offset + ($png ? 0 : 4))[1];
            $next = $offset + 8 + $size + ($png ? 4 : $size % 2);
            if ($next > $end) {
                break;
            }

            if (in_array($name, ['acTL', 'fcTL', 'fdAT', 'ANIM', 'ANMF'], true) ||
                ($name === 'VP8X' && $size >= 1 && (ord($bytes[$offset + 8]) & 2))) {
                $this->invalidImage('Las imágenes animadas no se admiten. Selecciona una imagen estática.');
            }

            $offset = $next;
            if ($png && $name === 'IEND' && $size === 0 && $offset === $end) {
                return;
            }
        }

        if ($png || $offset !== $end) {
            $this->invalidImage('La imagen está incompleta o dañada.');
        }
    }

    private function jpegOrientation(string $bytes): int
    {
        $end = strlen($bytes);
        $offset = 2;

        while ($offset + 4 <= $end && $bytes[$offset] === "\xFF") {
            $marker = ord($bytes[$offset + 1]);
            if ($marker === 0xFF) {
                $offset++;
                continue;
            }
            if ($marker === 0xDA || $marker === 0xD9) {
                break;
            }

            $length = unpack('n', $bytes, $offset + 2)[1];
            if ($length < 2 || $offset + 2 + $length > $end) {
                break;
            }
            if ($marker === 0xE1 && $length >= 16 && substr($bytes, $offset + 4, 6) === "Exif\0\0") {
                return $this->tiffOrientation(substr($bytes, $offset + 10, $length - 8));
            }
            $offset += 2 + $length;
        }

        return 1;
    }

    private function tiffOrientation(string $tiff): int
    {
        $order = substr($tiff, 0, 2);
        if (!in_array($order, ['II', 'MM'], true)) {
            return 1;
        }

        $short = $order === 'II' ? 'v' : 'n';
        $long = $order === 'II' ? 'V' : 'N';
        $offset = unpack($long, $tiff, 4)[1];
        if (unpack($short, $tiff, 2)[1] !== 42 || $offset < 8 || $offset + 2 > strlen($tiff)) {
            return 1;
        }

        $count = unpack($short, $tiff, $offset)[1];
        for ($i = 0, $entry = $offset + 2; $i < $count && $entry + 12 <= strlen($tiff); $i++, $entry += 12) {
            if (unpack($short, $tiff, $entry)[1] === 0x0112 &&
                unpack($short, $tiff, $entry + 2)[1] === 3 &&
                unpack($long, $tiff, $entry + 4)[1] === 1) {
                $orientation = unpack($short, $tiff, $entry + 8)[1];
                return $orientation >= 1 && $orientation <= 8 ? $orientation : 1;
            }
        }

        return 1;
    }

    private function orient(\GdImage $image, int $orientation): \GdImage
    {
        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, $orientation === 4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL);
        }

        $angle = match ($orientation) {
            3 => 180,
            5, 8 => 90,
            6, 7 => -90,
            default => 0,
        };
        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);
        if ($rotated === false) {
            $this->invalidImage('No se pudo corregir la orientación de la imagen.');
        }

        return $rotated;
    }

    private function invalidImage(string $message): never
    {
        throw ValidationException::withMessages([
            'image' => $message,
        ]);
    }
}
