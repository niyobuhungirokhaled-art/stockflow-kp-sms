<?php

namespace Tests\Unit;

use App\Services\Tenant\BulkProductImageService;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class BulkProductImageValidationTest extends TestCase
{
    public function test_nested_image_paths_are_supported(): void
    {
        (new BulkProductImageService)->validateEntry('product-images/CREAM-01_2.JPG', 1000, 500);
        $this->addToAssertionCount(1);
    }

    public function test_traversal_absolute_paths_and_scripts_are_rejected(): void
    {
        foreach (['../101.jpg', 'images/../../101.jpg', '/101.jpg', 'C:/101.jpg', 'images\\101.jpg', '101.jpg.php', "101\0.jpg"] as $name) {
            try {
                (new BulkProductImageService)->validateEntry($name, 1000, 500);
                $this->fail('Unsafe entry was accepted: ' . $name);
            } catch (RuntimeException $error) {
                $this->assertNotEmpty($error->getMessage());
            }
        }
    }

    public function test_oversize_empty_and_bomb_like_entries_are_rejected(): void
    {
        foreach ([[BulkProductImageService::MAX_IMAGE_BYTES + 1, 1000000], [0, 0], [1000000, 1]] as [$size, $compressed]) {
            try {
                (new BulkProductImageService)->validateEntry('101.jpg', $size, $compressed);
                $this->fail('Unsafe size was accepted.');
            } catch (RuntimeException $error) {
                $this->assertNotEmpty($error->getMessage());
            }
        }
    }

    public function test_fake_image_bytes_are_rejected(): void
    {
        $this->expectException(RuntimeException::class);
        (new BulkProductImageService)->encodeImage('<?php echo "fake image";');
    }

    public function test_image_is_reencoded_as_webp(): void
    {
        $image = imagecreatetruecolor(24, 24);
        ob_start(); imagepng($image); $bytes = ob_get_clean(); imagedestroy($image);
        $result = (new BulkProductImageService)->encodeImage($bytes);
        $this->assertSame('image/webp', getimagesizefromstring($result)['mime']);
    }
}
