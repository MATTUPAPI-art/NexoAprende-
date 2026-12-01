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
}
