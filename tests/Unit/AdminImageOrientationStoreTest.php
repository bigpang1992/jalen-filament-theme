<?php

namespace Tests\Unit;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Jalen\FilamentTheme\Support\Image\FileLogic;
use Jalen\FilamentTheme\Support\Image\ImageLogic;
use Tests\TestCase;

class AdminImageOrientationStoreTest extends TestCase
{
    private string $tmpDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmpDir = sys_get_temp_dir().'/jalen_admin_orient_'.uniqid();
        mkdir($this->tmpDir, 0755, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->tmpDir.'/*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($this->tmpDir);
        Storage::disk('public')->deleteDirectory('uploads/test-orient');
        parent::tearDown();
    }

    public function test_open_bakes_orientation_6_without_php_exif(): void
    {
        $source = $this->tmpDir.'/o6.jpg';
        $this->writeJpegWithOrientation($source, 6, 40, 20);

        $image = app(ImageLogic::class)->open($source);

        $this->assertSame(20, $image->width());
        $this->assertSame(40, $image->height());
    }

    public function test_small_jpeg_with_orientation_6_is_baked_not_copied(): void
    {
        $source = $this->tmpDir.'/o6.jpg';
        $this->writeJpegWithOrientation($source, 6, 40, 20);

        $upload = new UploadedFile($source, 'o6.jpg', 'image/jpeg', null, true);
        $this->assertLessThanOrEqual(FileLogic::SKIP_COMPRESS_MAX_BYTES, filesize($source));

        $relative = app(FileLogic::class)->storeAdminImageAt(
            $upload,
            'uploads/test-orient/o6-out.webp',
            'public',
        );
        $absolute = Storage::disk('public')->path($relative);

        $this->assertFileExists($absolute);
        $this->assertStringEndsWith('.webp', $relative);

        $info = getimagesize($absolute);
        $this->assertNotFalse($info);
        $this->assertSame(20, $info[0]);
        $this->assertSame(40, $info[1]);
    }

    private function writeJpegWithOrientation(string $path, int $orientation, int $w, int $h): void
    {
        $img = imagecreatetruecolor($w, $h);
        imagejpeg($img, $path, 90);
        imagedestroy($img);

        $jpeg = file_get_contents($path);
        $this->assertIsString($jpeg);

        $ifd = pack('v', 1).pack('v', 0x0112).pack('v', 3).pack('V', 1)
            .pack('v', $orientation).pack('v', 0).pack('V', 0);
        $tiff = 'II'.pack('v', 42).pack('V', 8).$ifd;
        $exifBody = "Exif\0\0".$tiff;
        $app1 = "\xFF\xE1".pack('n', strlen($exifBody) + 2).$exifBody;

        file_put_contents($path, "\xFF\xD8".$app1.substr($jpeg, 2));
    }
}
