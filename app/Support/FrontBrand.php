<?php

namespace App\Support;

final class FrontBrand
{
    public static function defaultLogoUrl(): string
    {
        foreach (['images/jalen-logo-mark.png', 'images/jalen-logo.png', 'images/jalen-logo.svg'] as $relative) {
            if (is_file(public_path($relative))) {
                return asset($relative);
            }
        }

        return asset('images/jalen-logo.svg');
    }
}
