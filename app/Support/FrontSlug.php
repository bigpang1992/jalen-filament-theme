<?php

namespace App\Support;

use Illuminate\Support\Str;

final class FrontSlug
{
    public static function from(string $name, string $fallback = 'item'): string
    {
        $slug = Str::slug($name);
        if ($slug !== '') {
            return $slug;
        }

        $fallback = Str::slug($fallback) ?: 'item';

        return $fallback.'-'.Str::lower(Str::random(6));
    }
}
