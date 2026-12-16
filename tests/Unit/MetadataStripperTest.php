<?php

namespace Tests\Unit;

use Jalen\FilamentTheme\Support\Image\MetadataStripper;
use PHPUnit\Framework\TestCase;

class MetadataStripperTest extends TestCase
{
    public function test_jpeg_exif_and_comments_are_removed(): void
    {
        $jpeg = $this->jpeg(orientation: 1);
        $stripped = MetadataStripper::strip($jpeg, 'image/jpeg');

        $this->assertNotNull($stripped);
        $this->assertStringNotContainsString('Exif', $stripped);
        $this->assertStringNotContainsString('secret-gps', $stripped);
        $this->assertStringStartsWith("\xFF\xD8\xFF\xE0", $stripped, 'APP0 保留');
        $this->assertStringEndsWith("\xFF\xDA\x00\x02PIXELS\xFF\xD9", $stripped, '扫描数据原样保留');
    }

    public function test_rotated_jpeg_requests_reencode(): void
    {
        $this->assertNull(MetadataStripper::strip($this->jpeg(orientation: 6), 'image/jpeg'));
    }

    public function test_png_text_chunks_are_removed(): void
    {
        $png = "\x89PNG\r\n\x1A\n"
            .$this->pngChunk('IHDR', str_repeat("\0", 13))
            .$this->pngChunk('tEXt', "Author\0secret-name")
            .$this->pngChunk('IDAT', 'DATA')
            .$this->pngChunk('IEND', '');

        $stripped = MetadataStripper::strip($png, 'image/png');

        $this->assertStringNotContainsString('secret-name', $stripped);
        $this->assertStringContainsString('IHDR', $stripped);
        $this->assertStringContainsString('IDAT', $stripped);
        $this->assertStringEndsWith('IEND'.pack('N', crc32('IEND')), $stripped);
    }

    public function test_unknown_formats_pass_through(): void
    {
        $this->assertSame('GIF89a...', MetadataStripper::strip('GIF89a...', 'image/gif'));
    }

    private function jpeg(int $orientation): string
    {
        // TIFF 小端：IFD0 一个条目 0x0112（Orientation, SHORT, 1）
        $tiff = 'II'.pack('v', 42).pack('V', 8)
            .pack('v', 1)
            .pack('v', 0x0112).pack('v', 3).pack('V', 1).pack('v', $orientation).pack('v', 0)
            .pack('V', 0)
            .'secret-gps';
        $app1 = "Exif\0\0".$tiff;
        $comment = 'secret-gps comment';

        return "\xFF\xD8"
            ."\xFF\xE0".pack('n', 16)."JFIF\0".str_repeat("\0", 9)
            ."\xFF\xE1".pack('n', strlen($app1) + 2).$app1
            ."\xFF\xFE".pack('n', strlen($comment) + 2).$comment
            ."\xFF\xDA\x00\x02PIXELS\xFF\xD9";
    }

    private function pngChunk(string $type, string $data): string
    {
        return pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));
    }
}
