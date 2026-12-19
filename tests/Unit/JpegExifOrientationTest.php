<?php

namespace Tests\Unit;

use Jalen\FilamentTheme\Support\Image\JpegExifOrientation;
use PHPUnit\Framework\TestCase;

class JpegExifOrientationTest extends TestCase
{
    private string $tmpDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmpDir = sys_get_temp_dir().'/jalen_exif_'.uniqid();
        mkdir($this->tmpDir, 0755, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->tmpDir.'/*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($this->tmpDir);
        parent::tearDown();
    }

    public function test_reads_orientation_6_from_little_endian_exif(): void
    {
        $path = $this->tmpDir.'/o6.jpg';
        $this->writeJpegWithOrientation($path, 6);

        $this->assertSame(6, JpegExifOrientation::read($path));
    }

    public function test_returns_null_when_orientation_absent(): void
    {
        $path = $this->tmpDir.'/plain.jpg';
        $img = imagecreatetruecolor(4, 4);
        imagejpeg($img, $path, 90);
        imagedestroy($img);

        $this->assertNull(JpegExifOrientation::read($path));
    }

    public function test_returns_null_for_non_jpeg(): void
    {
        $path = $this->tmpDir.'/x.webp';
        $img = imagecreatetruecolor(4, 4);
        imagewebp($img, $path, 80);
        imagedestroy($img);

        $this->assertNull(JpegExifOrientation::read($path));
    }

    private function writeJpegWithOrientation(string $path, int $orientation): void
    {
        $img = imagecreatetruecolor(8, 4);
        imagejpeg($img, $path, 90);
        imagedestroy($img);

        $jpeg = file_get_contents($path);
        $this->assertIsString($jpeg);
        $this->assertStringStartsWith("\xFF\xD8", $jpeg);

        $ifd = pack('v', 1)
            .pack('v', 0x0112)
            .pack('v', 3)
            .pack('V', 1)
            .pack('v', $orientation)
            .pack('v', 0)
            .pack('V', 0);

        $tiff = 'II'.pack('v', 42).pack('V', 8).$ifd;
        $exifBody = "Exif\0\0".$tiff;
        $app1 = "\xFF\xE1".pack('n', strlen($exifBody) + 2).$exifBody;

        file_put_contents($path, "\xFF\xD8".$app1.substr($jpeg, 2));
    }
}
