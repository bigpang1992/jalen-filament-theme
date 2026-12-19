<?php

namespace App\Support;

final class OfficialPlaceholder
{
    public static function hero(): string
    {
        return asset('images/official/hero.svg');
    }

    public static function banner(): string
    {
        return asset('images/official/banner.svg');
    }

    public static function about(): string
    {
        return asset('images/official/about.svg');
    }

    public static function news(): string
    {
        return asset('images/official/news.svg');
    }

    public static function sustain(): string
    {
        return asset('images/official/sustain.svg');
    }

    public static function category(?string $slug): string
    {
        $slug = is_string($slug) ? $slug : '';
        $map = [
            'glycine' => 'cat-glycine',
            'intermediates' => 'cat-intermediates',
            'chelates' => 'cat-chelates',
            'derivatives' => 'cat-derivatives',
            'others' => 'cat-others',
        ];

        return asset('images/official/'.($map[$slug] ?? 'cat-others').'.svg');
    }

    public static function productCover(?string $cover, ?string $categorySlug): string
    {
        return CmsMedia::url($cover) ?: self::category($categorySlug);
    }
}
