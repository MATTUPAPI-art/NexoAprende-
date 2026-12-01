<?php

namespace Tests\Feature;

use App\Services\QuestionnaireImageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class QuestionnaireImageServiceTest extends TestCase
{
    private QuestionnaireImageService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->service = app(
            QuestionnaireImageService::class
        );
    }

    public function test_jpeg_is_converted_to_webp(): void
    {
        $file = UploadedFile::fake()
            ->image('question.jpg', 800, 600);

        $path = $this->service->store($file);

        Storage::disk('local')->assertExists($path);

        $this->assertStringEndsWith('.webp', $path);

        $information = getimagesizefromstring(
            Storage::disk('local')->get($path)
        );

        $this->assertSame(
            IMAGETYPE_WEBP,
            $information[2]
        );
    }

    public function test_large_image_is_resized(): void
    {
        $file = UploadedFile::fake()
            ->image('large.jpg', 2560, 1920);

        $path = $this->service->store($file);

        $information = getimagesizefromstring(
            Storage::disk('local')->get($path)
        );

        $this->assertSame(1280, $information[0]);
        $this->assertSame(960, $information[1]);
    }

    public function test_small_image_is_not_enlarged(): void
    {
        $file = UploadedFile::fake()
            ->image('small.png', 400, 300);

        $path = $this->service->store($file);

        $information = getimagesizefromstring(
            Storage::disk('local')->get($path)
        );

        $this->assertSame(400, $information[0]);
        $this->assertSame(300, $information[1]);
    }

    public function test_png_is_converted_to_webp(): void
    {
        $file = UploadedFile::fake()
            ->image('question.png', 600, 400);

        $path = $this->service->store($file);

        $information = getimagesizefromstring(
            Storage::disk('local')->get($path)
        );

        $this->assertSame(
            IMAGETYPE_WEBP,
            $information[2]
        );
    }

    public function test_files_larger_than_five_mb_are_rejected(): void
    {
        $file = UploadedFile::fake()
            ->image('heavy.jpg', 800, 600)
            ->size(5121);

        $this->expectException(
            ValidationException::class
        );

        $this->service->store($file);
    }

    public function test_invalid_images_are_rejected(): void
    {
        $file = UploadedFile::fake()
            ->createWithContent(
                'invalid.jpg',
                'This is not a real image.'
            );

        $this->expectException(
            ValidationException::class
        );

        $this->service->store($file);
    }

    public function test_image_names_are_unique(): void
    {
        $file = UploadedFile::fake()
            ->image('same.jpg', 400, 300);

        $first = $this->service->store($file);
        $second = $this->service->store($file);

        $this->assertNotSame($first, $second);

        Storage::disk('local')->assertExists($first);
        Storage::disk('local')->assertExists($second);
    }

    public function test_stored_image_can_be_deleted(): void
    {
        $file = UploadedFile::fake()
            ->image('question.jpg', 400, 300);

        $path = $this->service->store($file);

        Storage::disk('local')->assertExists($path);

        $this->service->delete($path);

        Storage::disk('local')->assertMissing($path);
    }

    public function test_service_cannot_delete_unrelated_files(): void
    {
        Storage::disk('local')->put(
            'protected.txt',
            'Protected content'
        );

        $this->service->delete('protected.txt');

        Storage::disk('local')
            ->assertExists('protected.txt');
    }
        public function test_webp_images_are_accepted(): void
    {
        $image = imagecreatetruecolor(600, 400);

        ob_start();
        imagewebp($image);
        $contents = ob_get_clean();

        $file = UploadedFile::fake()
            ->createWithContent('original.webp', $contents);

        $path = $this->service->store($file);

        Storage::disk('local')->assertExists($path);

        $information = getimagesizefromstring(
            Storage::disk('local')->get($path)
        );

        $this->assertSame(IMAGETYPE_WEBP, $information[2]);
    }

    public function test_transparent_images_preserve_transparency(): void
    {
        $image = imagecreatetruecolor(200, 200);

        imagealphablending($image, false);
        imagesavealpha($image, true);

        $transparent = imagecolorallocatealpha(
            $image,
            0,
            0,
            0,
            127
        );

        imagefill($image, 0, 0, $transparent);

        ob_start();
        imagepng($image);
        $contents = ob_get_clean();

        $file = UploadedFile::fake()
            ->createWithContent('transparent.png', $contents);

        $path = $this->service->store($file);

        $optimized = imagecreatefromstring(
            Storage::disk('local')->get($path)
        );

        $color = imagecolorsforindex(
            $optimized,
            imagecolorat($optimized, 0, 0)
        );

        $this->assertSame(127, $color['alpha']);
    }

    public function test_excessive_image_dimensions_are_rejected(): void
    {
        $file = UploadedFile::fake()
            ->image('huge.jpg', 4000, 4000);

        $this->expectException(
            ValidationException::class
        );

        $this->service->store($file);
    }

    public function test_jpeg_orientation_is_applied_and_metadata_is_not_copied(): void
    {
        $image = imagecreatetruecolor(80, 40);
        imagefilledrectangle($image, 0, 0, 39, 39, 0xE52020);
        imagefilledrectangle($image, 40, 0, 79, 39, 0x2040E5);

        foreach ([2, 6] as $orientation) {
            // A minimal little-endian TIFF IFD with the orientation tag.
            $tiff = 'II'.pack('vV', 42, 8).pack('v', 1)
                .pack('vvVvvV', 0x0112, 3, 1, $orientation, 0, 0);
            $metadata = "Exif\0\0".$tiff;
            $original = $this->encodeFixture($image, 'jpeg');
            $withExif = substr($original, 0, 2)."\xFF\xE1"
                .pack('n', strlen($metadata) + 2).$metadata.substr($original, 2);

            $path = $this->service->store(UploadedFile::fake()->createWithContent('orientation.jpg', $withExif));
            $output = Storage::disk('local')->get($path);
            $this->assertStringNotContainsString('Exif', $output);
            $optimized = imagecreatefromstring($output);
            if ($orientation === 6) {
                $this->assertSame([40, 80], [imagesx($optimized), imagesy($optimized)]);
                $top = imagecolorsforindex($optimized, imagecolorat($optimized, 20, 10));
                $bottom = imagecolorsforindex($optimized, imagecolorat($optimized, 20, 70));
                $this->assertGreaterThan($top['blue'], $top['red']);
                $this->assertGreaterThan($bottom['red'], $bottom['blue']);
            } else {
                $this->assertSame([80, 40], [imagesx($optimized), imagesy($optimized)]);
                $left = imagecolorsforindex($optimized, imagecolorat($optimized, 10, 20));
                $this->assertGreaterThan($left['red'], $left['blue']);
            }
        }
    }

    public function test_animated_png_and_webp_are_explicitly_rejected(): void
    {
        $image = imagecreatetruecolor(20, 20);
        $png = $this->encodeFixture($image, 'png');
        $animation = 'acTL'.pack('NN', 1, 0);
        $animatedPng = substr($png, 0, 33).pack('N', 8).$animation
            .pack('N', crc32($animation)).substr($png, 33);

        $webp = $this->encodeFixture($image, 'webp');
        $chunks = "VP8X".pack('V', 10)."\x02\0\0\0\x13\0\0\x13\0\0".substr($webp, 12);
        $animatedWebp = 'RIFF'.pack('V', strlen($chunks) + 4).'WEBP'.$chunks;

        foreach (['animated.png' => $animatedPng, 'animated.webp' => $animatedWebp] as $name => $bytes) {
            try {
                $this->service->store(UploadedFile::fake()->createWithContent($name, $bytes));
                $this->fail('La imagen animada fue aceptada.');
            } catch (ValidationException $exception) {
                $this->assertStringContainsString('animadas', $exception->errors()['image'][0]);
            }
        }

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_truncated_jpeg_with_valid_header_is_rejected(): void
    {
        $jpeg = $this->encodeFixture(imagecreatetruecolor(20, 20), 'jpeg');
        $truncated = UploadedFile::fake()->createWithContent('truncated.jpg', substr($jpeg, 0, -2));
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('El archivo JPEG está incompleto o dañado.');
        $this->service->store($truncated);
    }

    private function encodeFixture(\GdImage $image, string $format): string
    {
        ob_start();
        match ($format) {
            'jpeg' => imagejpeg($image),
            'png' => imagepng($image),
            'webp' => imagewebp($image),
        };

        return ob_get_clean();
    }
}
