<?php

namespace Jalen\FilamentTheme\Support\Image;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Interfaces\ImageInterface;
use RuntimeException;

/**
 * 后台图片落盘：≤200KB 保留原格式（无损剥离 EXIF 等元数据）；更大或带旋转方向则缩边并转 webp。写入指定 filesystem disk。
 */
class FileLogic
{
    public const SKIP_COMPRESS_MAX_BYTES = 200 * 1024;

    public const ENCODE_MEMORY_LIMIT = '512M';

    public function __construct(private readonly ImageLogic $images) {}

    /**
     * @return string disk 内相对路径（小图时扩展名可能不是 webp）
     */
    public function storeAdminImageAt(UploadedFile $file, string $relativePath, string $disk = 'public'): string
    {
        $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
        if ($relativePath === '') {
            throw new RuntimeException('Upload path is empty.');
        }

        $source = (string) $file->getRealPath();
        if ($source === '' || ! is_file($source)) {
            throw new RuntimeException('Unable to read uploaded image.');
        }

        $sourceMime = (string) ($file->getMimeType() ?: 'image/jpeg');
        $size = (int) $file->getSize();
        if ($size <= 0) {
            $size = (int) filesize($source);
        }

        // 小图原可跳过压缩，但 JPEG 若带 Orientation≠1，原样拷贝会在无 EXIF 预览里方向错。
        $canSkipCompress = $size > 0
            && $size <= self::SKIP_COMPRESS_MAX_BYTES
            && ! $this->images->needsExifOrientationFix($source);

        if ($canSkipCompress) {
            $stripped = MetadataStripper::strip((string) file_get_contents($source), $sourceMime);

            if ($stripped !== null) {
                $relativePath = $this->withExtension($relativePath, $this->extensionForMime($sourceMime));
                $this->writeBytesToDisk($stripped, $disk, $relativePath);

                return $relativePath;
            }
        }

        $relativePath = $this->withExtension($relativePath, 'webp');
        $this->encodeToDisk($file, $disk, $relativePath, $sourceMime);

        return $relativePath;
    }

    /**
     * 后台视频原样落盘（返回指定 disk 内相对路径，无前导 /）。
     *
     * 安全校验：拒绝空路径与路径穿越；基于真实文件内容检测 MIME（finfo）并强制按服务端裁定扩展名重写。
     */
    public function storeAdminVideoAt(UploadedFile $file, string $relativePath, string $disk = 'public'): string
    {
        $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
        $decoded = rawurldecode($relativePath);
        if ($relativePath === ''
            || str_contains($relativePath, '..')
            || str_contains($decoded, '..')
            || preg_match('/[\x00-\x1f]/', $relativePath) === 1
        ) {
            throw new RuntimeException('Invalid video upload path.');
        }

        $source = (string) $file->getRealPath();
        if ($source === '' || ! is_file($source) || ! is_readable($source)) {
            throw new RuntimeException('Unable to read uploaded video.');
        }

        $size = (int) $file->getSize();
        if ($size <= 0) {
            $size = (int) filesize($source);
        }
        if ($size <= 0) {
            throw new RuntimeException('Uploaded video file is empty.');
        }

        $mime = $this->detectVideoMime($source, (string) ($file->getMimeType() ?: ''));
        $extension = $this->videoExtensionForMime($mime, (string) $file->getClientOriginalExtension());
        if ($extension === null) {
            throw new RuntimeException('Unsupported video type.');
        }

        $relativePath = $this->withExtension($relativePath, $extension);
        $this->copyToDisk($source, $disk, $relativePath);

        return $relativePath;
    }

    private function detectVideoMime(string $source, string $fallbackMime): string
    {
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $detected = finfo_file($finfo, $source);
                finfo_close($finfo);
                if (is_string($detected) && $detected !== '') {
                    return strtolower(trim($detected));
                }
            }
        }

        return strtolower(trim($fallbackMime));
    }

    private function videoExtensionForMime(string $mime, string $clientExtension): ?string
    {
        $fromMime = match (true) {
            $mime === 'video/webm' => 'webm',
            $mime === 'video/quicktime' => 'mov',
            $mime === 'video/mp4', $mime === 'application/mp4' => 'mp4',
            default => null,
        };

        if ($fromMime !== null) {
            return $fromMime;
        }

        $clientExtension = strtolower(ltrim($clientExtension, '.'));

        return in_array($clientExtension, ['mp4', 'webm', 'mov'], true) && str_starts_with($mime, 'video/')
            ? $clientExtension
            : null;
    }

    private function copyToDisk(string $source, string $disk, string $relativePath): void
    {
        $absolutePath = $this->absolutePath($disk, $relativePath);
        $this->ensureDirectory(dirname($absolutePath));

        if (! copy($source, $absolutePath) || ! is_file($absolutePath) || (int) filesize($absolutePath) <= 0) {
            @unlink($absolutePath);

            throw new RuntimeException('Unable to write uploaded video file.');
        }
    }

    private function encodeToDisk(
        UploadedFile $file,
        string $disk,
        string $relativePath,
        string $sourceMime,
    ): void {
        $absolutePath = $this->absolutePath($disk, $relativePath);
        $this->ensureDirectory(dirname($absolutePath));

        $source = (string) $file->getRealPath();
        if ($source === '' || ! is_file($source)) {
            throw new RuntimeException('Unable to read uploaded image.');
        }

        $previousLimit = $this->raiseMemoryLimit(self::ENCODE_MEMORY_LIMIT);

        try {
            $image = $this->images->open($source);
            $image = $this->images->downscale($image, ImageLogic::PHOTO_MAX_EDGE);
            $this->write($image, $absolutePath, $sourceMime, ImageLogic::PHOTO_QUALITY);
        } finally {
            unset($image);
            if ($previousLimit !== null) {
                @ini_set('memory_limit', $previousLimit);
            }
        }
    }

    private function write(
        ImageInterface $image,
        string $absolutePath,
        string $sourceMime,
        int $quality
    ): void {
        $this->images->save($image, $absolutePath, $sourceMime, $quality);

        if (! is_file($absolutePath)) {
            throw new RuntimeException('Unable to write image file.');
        }
    }

    private function writeBytesToDisk(string $bytes, string $disk, string $relativePath): void
    {
        $absolutePath = $this->absolutePath($disk, $relativePath);
        $this->ensureDirectory(dirname($absolutePath));

        if (file_put_contents($absolutePath, $bytes) === false || ! is_file($absolutePath)) {
            throw new RuntimeException('Unable to copy uploaded image.');
        }
    }

    private function absolutePath(string $disk, string $relativePath): string
    {
        return Storage::disk($disk)->path($relativePath);
    }

    private function ensureDirectory(string $absoluteDir): void
    {
        if (! is_dir($absoluteDir) && ! mkdir($absoluteDir, 0755, true) && ! is_dir($absoluteDir)) {
            throw new RuntimeException('Unable to create upload directory.');
        }
    }

    private function withExtension(string $relativePath, string $extension): string
    {
        $extension = ltrim(strtolower($extension), '.');
        $stem = preg_replace('/\.[^.]+$/', '', $relativePath) ?: $relativePath;

        return $stem.'.'.$extension;
    }

    private function extensionForMime(string $mime): string
    {
        $mime = strtolower(trim($mime));

        return match (true) {
            str_contains($mime, 'png') => 'png',
            str_contains($mime, 'webp') => 'webp',
            str_contains($mime, 'gif') => 'gif',
            default => 'jpg',
        };
    }

    private function raiseMemoryLimit(string $needed): ?string
    {
        $previous = ini_get('memory_limit');
        if (! is_string($previous) || $previous === '' || $previous === '-1') {
            return null;
        }

        $prevBytes = $this->iniToBytes($previous);
        $needBytes = $this->iniToBytes($needed);
        if ($prevBytes <= 0 || $needBytes <= 0 || $prevBytes >= $needBytes) {
            return null;
        }

        if (@ini_set('memory_limit', $needed) === false) {
            return null;
        }

        return $previous;
    }

    private function iniToBytes(string $value): int
    {
        $value = trim($value);
        if ($value === '' || $value === '-1') {
            return 0;
        }

        if (! preg_match('/^(\d+)([KMG])?$/i', $value, $matches)) {
            return is_numeric($value) ? (int) $value : 0;
        }

        $n = (int) $matches[1];
        $unit = strtoupper($matches[2] ?? '');

        return match ($unit) {
            'G' => $n * 1024 * 1024 * 1024,
            'M' => $n * 1024 * 1024,
            'K' => $n * 1024,
            default => $n,
        };
    }
}
