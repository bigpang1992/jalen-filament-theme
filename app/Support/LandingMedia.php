<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

final class LandingMedia
{
    public static function url(?string $path): ?string
    {
        $url = CmsMedia::url($path);

        return is_string($url) && $url !== '' ? $url : null;
    }

    public static function exists(?string $path): bool
    {
        if (! is_string($path) || $path === '') {
            return false;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return true;
        }

        $relative = ltrim($path, '/');

        return is_file(public_path($relative)) || Storage::disk('public')->exists($relative);
    }
}
