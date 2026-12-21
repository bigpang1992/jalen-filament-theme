<?php

namespace App\Support;

use ArrayObject;
use Illuminate\Support\Facades\Storage;

final class CmsMedia
{
    public static function url(?string $path): ?string
    {
        if (! is_string($path) || $path === '') {
            return null;
        }

        $normalized = strtolower(parse_url($path, PHP_URL_PATH) ?: $path);
        if (str_ends_with($normalized, '.svg')) {
            return null;
        }

        $memo = once(fn (): ArrayObject => new ArrayObject());
        if ($memo->offsetExists($path)) {
            return $memo[$path];
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $memo[$path] = $path;
        }

        $relative = ltrim((string) (parse_url($path, PHP_URL_PATH) ?: $path), '/');
        if ($relative !== '' && Storage::disk('public')->exists($relative)) {
            return $memo[$path] = Storage::disk('public')->url($relative);
        }

        if ($relative !== '' && is_file(public_path($relative))) {
            return $memo[$path] = asset($relative);
        }

        return $memo[$path] = null;
    }
}
