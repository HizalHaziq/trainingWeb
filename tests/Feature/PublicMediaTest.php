<?php

namespace Tests\Feature;

use App\Rules\SafeRasterImage;
use App\Support\PublicMedia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicMediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_real_jpg_png_and_webp_images_pass_content_validation(): void
    {
        $files = [
            $this->imageUpload(),
            UploadedFile::fake()->createWithContent('synthetic.jpg', file_get_contents(base_path('tests/Fixtures/synthetic.jpg'))),
            UploadedFile::fake()->createWithContent('synthetic.webp', file_get_contents(public_path('images/demo/fire-safety.webp'))),
        ];
        foreach ($files as $file) {
            $this->assertTrue(Validator::make(['image' => $file], ['image' => [new SafeRasterImage]])->passes());
        }
    }

    public static function unsafeFiles(): array
    {
        return [
            'svg disguised as png' => ['image.png', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'],
            'php disguised as jpg' => ['image.jpg', '<?php echo "synthetic";'],
            'plain text' => ['image.png', 'This is not an image.'],
            'gif unsupported' => ['image.gif', 'GIF89a'],
        ];
    }

    #[DataProvider('unsafeFiles')]
    public function test_executable_or_non_image_content_is_rejected(string $name, string $content): void
    {
        $file = UploadedFile::fake()->createWithContent($name, $content);
        $validator = Validator::make(['image' => $file], ['image' => [new SafeRasterImage]]);
        $this->assertTrue($validator->fails());
        $this->assertNotEmpty($validator->errors()->get('image'));
    }

    public function test_valid_image_bytes_with_an_executable_extension_are_rejected(): void
    {
        $validator = Validator::make(['image' => $this->imageUpload('image.php')], ['image' => [new SafeRasterImage]]);
        $this->assertTrue($validator->fails());
    }

    public function test_large_images_are_rejected_even_with_a_valid_mime_signature(): void
    {
        $file = $this->imageUpload()->size(6000);
        $this->assertTrue(Validator::make(['image' => $file], ['image' => [new SafeRasterImage]])->fails());
    }

    public function test_missing_or_unsafe_storage_paths_use_a_local_fallback(): void
    {
        Storage::fake('public');
        foreach ([null, 'trainings/missing.png', '../private/secret.png', 'https://example.test/image.png', 'trainings/code.php'] as $path) {
            $this->assertSame(asset('images/training-fallback.svg'), PublicMedia::url($path));
        }
        Storage::disk('public')->put('trainings/example.png', $this->imageUpload()->getContent());
        $this->assertStringContainsString('/storage/trainings/example.png', PublicMedia::url('trainings/example.png'));
    }
}
