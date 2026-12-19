<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

final class CmsMedia
{
    public static function url(?string $path): ?string
    {
        if (! is_string($path) || $path === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->url($path);
        }

        return asset(ltrim($path, '/'));
    }
}
