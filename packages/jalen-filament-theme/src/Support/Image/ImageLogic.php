<?php

namespace Jalen\FilamentTheme\Support\Image;

use GdImage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;
use RuntimeException;

/**
 * 图像处理：EXIF 纠正、缩边、webp 编码（照片有损；图形有损/无损取更小）。
 */
class ImageLogic
{
    public const PHOTO_MAX_EDGE = 2000;

    public const PHOTO_QUALITY = 88;

    public const AVATAR_SIZE = 256;

    public const AVATAR_QUALITY = 90;

    private readonly ImageManager $manager;

    public function __construct()
    {
        // autoOrientation 依赖 php-exif；关掉后改由本类自解析 Orientation。
        $this->manager = new ImageManager(new Driver(), autoOrientation: false);
    }

    public function open(string $absolutePath): ImageInterface
    {
        try {
            $image = $this->manager->read($absolutePath);

            return $this->applyExifOrientation($image, $absolutePath);
        } catch (\Throwable $e) {
            throw new RuntimeException('Unable to decode image: '.$e->getMessage(), 0, $e);
        }
    }

    /**
     * JPEG 是否需要按 EXIF Orientation 转正（供 FileLogic 决定能否「小图原样拷贝」）。
     */
    public function needsExifOrientationFix(string $absolutePath): bool
    {
        $orientation = JpegExifOrientation::read($absolutePath);

        return $orientation !== null && $orientation !== 1;
    }

    /**
     * 按 JPEG EXIF Orientation 旋转/翻转；非 JPEG 或无标记则原样返回。
     */
    private function applyExifOrientation(ImageInterface $image, string $absolutePath): ImageInterface
    {
        if (! $this->needsExifOrientationFix($absolutePath)) {
            return $image;
        }

        $orientation = JpegExifOrientation::read($absolutePath);

        return match ($orientation) {
            2 => $image->flop(),
            3 => $image->rotate(180),
            4 => $image->rotate(180)->flop(),
            5 => $image->rotate(270)->flop(),
            6 => $image->rotate(270),
            7 => $image->rotate(90)->flop(),
            8 => $image->rotate(90),
            default => $image,
        };
    }

    public function downscale(ImageInterface $image, int $maxEdge): ImageInterface
    {
        if ($maxEdge <= 0) {
            return $image;
        }

        return $image->scaleDown(width: $maxEdge, height: $maxEdge);
    }

    /**
     * @param  array{x?:float|int,y?:float|int,w?:float|int,h?:float|int}|null  $crop
     */
    public function fitSquare(ImageInterface $image, ?array $crop, int $size): ImageInterface
    {
        $size = max(16, $size);

        if ($crop !== null) {
            return $this->square($image, $crop, $size);
        }

        $width = $image->width();
        $height = $image->height();

        if ($height > 0 && abs(($width / $height) - 1.0) < 0.02) {
            return $image->scaleDown(width: $size, height: $size);
        }

        return $image->cover($size, $size);
    }

    /**
     * @param  array{x?:float|int,y?:float|int,w?:float|int,h?:float|int}  $crop
     */
    public function square(ImageInterface $image, array $crop, int $size): ImageInterface
    {
        $size = max(16, $size);
        $width = $image->width();
        $height = $image->height();

        $x = (int) round($this->clamp((float) ($crop['x'] ?? 0), 0, 1) * $width);
        $y = (int) round($this->clamp((float) ($crop['y'] ?? 0), 0, 1) * $height);
        $w = (int) round($this->clamp((float) ($crop['w'] ?? 1), 0.01, 1) * $width);
        $h = (int) round($this->clamp((float) ($crop['h'] ?? 1), 0.01, 1) * $height);

        $w = max(1, min($w, $width - $x));
        $h = max(1, min($h, $height - $y));

        return $image->crop($w, $h, $x, $y)->cover($size, $size);
    }

    public function save(
        ImageInterface $image,
        string $absolutePath,
        string $sourceMime = 'image/jpeg',
        int $quality = self::PHOTO_QUALITY
    ): int {
        $native = $this->native($image);

        if ($this->isPhotoSource($sourceMime)) {
            return $this->writeWebp($native, $absolutePath, false, $quality);
        }

        return $this->writeSmallestGraphic($native, $absolutePath, $quality);
    }

    public function native(ImageInterface $image): GdImage
    {
        $native = $image->core()->native();

        if (! $native instanceof GdImage) {
            throw new RuntimeException('Unsupported image driver output.');
        }

        return $native;
    }

    private function writeSmallestGraphic(GdImage $native, string $absolutePath, int $quality): int
    {
        $lossy = $this->encodeWebp($native, false, $quality);
        $lossless = $this->encodeWebp($native, true, 100);
        $best = strlen($lossless) < strlen($lossy) ? $lossless : $lossy;

        return $this->writeToFile($absolutePath, $best);
    }

    private function isPhotoSource(string $mime): bool
    {
        return ! in_array(strtolower($mime), ['image/png', 'image/gif', 'image/webp'], true);
    }

    private function encodeWebp(GdImage $image, bool $lossless, int $quality): string
    {
        $this->preserveAlpha($image);
        ob_start();

        if ($lossless) {
            imagewebp($image, null, defined('IMG_WEBP_LOSSLESS') ? IMG_WEBP_LOSSLESS : 100);
        } else {
            imagewebp($image, null, max(1, min(100, $quality)));
        }

        return (string) ob_get_clean();
    }

    private function writeWebp(GdImage $image, string $absolutePath, bool $lossless, int $quality): int
    {
        $this->preserveAlpha($image);

        $ok = $lossless
            ? imagewebp($image, $absolutePath, defined('IMG_WEBP_LOSSLESS') ? IMG_WEBP_LOSSLESS : 100)
            : imagewebp($image, $absolutePath, max(1, min(100, $quality)));

        if (! $ok) {
            throw new RuntimeException('Unable to write webp file.');
        }

        return (int) filesize($absolutePath);
    }

    private function writeToFile(string $absolutePath, string $bytes): int
    {
        if (file_put_contents($absolutePath, $bytes) === false) {
            throw new RuntimeException('Unable to write image file.');
        }

        return strlen($bytes);
    }

    private function preserveAlpha(GdImage $image): void
    {
        imagealphablending($image, false);
        imagesavealpha($image, true);
    }

    private function clamp(float $value, float $min, float $max): float
    {
        if (is_nan($value) || is_infinite($value)) {
            return $min;
        }

        return max($min, min($max, $value));
    }
}
