<?php

declare(strict_types=1);

namespace App\Support\Forum\Content;

use App\Support\Forum\ForumContent;
use App\Support\Forum\ForumImages;
use finfo;
use Illuminate\Support\Facades\Storage;

/** 只读取 /storage/ 与 /images/ 目录内的真实图片。 */
final class ForumPublicImageSource
{
    private const TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    private const MAX_PIXELS = 40000000;

    /** @return array{bytes: string, extension: string, hash: string}|null */
    public static function read(string $src): ?array
    {
        $path = self::resolve($src);
        if ($path === null) {
            return null;
        }
        $size = filesize($path);
        if ($size === false || $size <= 0 || $size > ForumImages::MAX_KB * 1024) {
            return null;
        }
        $bytes = file_get_contents($path, false, null, 0, ForumImages::MAX_KB * 1024 + 1);
        if (! is_string($bytes) || $bytes === '' || strlen($bytes) > ForumImages::MAX_KB * 1024) {
            return null;
        }
        $extension = self::detect($bytes);
        if ($extension === null) {
            return null;
        }

        return ['bytes' => $bytes, 'extension' => $extension, 'hash' => hash('sha256', $bytes)];
    }

    private static function resolve(string $src): ?string
    {
        if (ForumContent::localImage($src) !== $src || ! ForumContent::isPublicImage($src)) {
            return null;
        }
        [$root, $relative] = str_starts_with($src, '/storage/')
            ? [Storage::disk('public')->path(''), substr($src, strlen('/storage/'))]
            : [public_path('images'), substr($src, strlen('/images/'))];

        $root = rtrim($root, '/\\');
        $base = realpath($root);
        if ($base === false || ! is_dir($base)) {
            return null;
        }

        $current = $base;
        foreach (explode('/', $relative) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return null;
            }
            $current .= DIRECTORY_SEPARATOR.$segment;
            if (is_link($current)) {
                return null;
            }
        }

        $real = realpath($current);
        if ($real === false || ! is_file($real) || ! is_readable($real)) {
            return null;
        }
        $prefix = self::normalize($base).'/';

        return str_starts_with(self::normalize($real), $prefix) ? $real : null;
    }

    private static function detect(string $bytes): ?string
    {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        $extension = is_string($mime) ? (self::TYPES[$mime] ?? null) : null;
        if ($extension === null) {
            return null;
        }
        $info = getimagesizefromstring($bytes);
        if ($info === false || $info['mime'] !== $mime) {
            return null;
        }
        [$width, $height] = $info;

        return $width > 0 && $height > 0 && $width * $height <= self::MAX_PIXELS ? $extension : null;
    }

    private static function normalize(string $path): string
    {
        $path = rtrim(str_replace('\\', '/', $path), '/');

        return DIRECTORY_SEPARATOR === '\\' ? strtolower($path) : $path;
    }
}
