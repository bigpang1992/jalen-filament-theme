<?php

namespace App\Support;

final class OfficialPlaceholder
{
    public static function hero(): string
    {
        return self::file('hero');
    }

    public static function banner(): string
    {
        return self::file('banner');
    }

    public static function about(): string
    {
        return self::file('about');
    }

    public static function news(): string
    {
        return self::file('news');
    }

    public static function sustain(): string
    {
        return self::file('sustain');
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

        return self::file($map[$slug] ?? 'cat-others');
    }

    public static function productCover(?string $cover, ?string $categorySlug, ?string $productSlug = null): string
    {
        $own = self::ownFile('products', $productSlug);
        if ($own !== null && self::isSharedCover($cover)) {
            return $own;
        }

        $url = CmsMedia::url($cover);
        if (is_string($url) && $url !== '') {
            return $url;
        }

        return $own ?? self::category($categorySlug);
    }

    public static function articleImage(?string $cover, ?string $slug): ?string
    {
        $own = self::ownFile('articles', $slug);
        if ($own !== null && self::isSharedCover($cover)) {
            return $own;
        }

        $url = CmsMedia::url($cover);
        if (is_string($url) && $url !== '' && ! self::isSharedCover($cover)) {
            return $url;
        }

        return $own;
    }

    public static function articleCover(?string $cover, ?string $slug): string
    {
        return self::articleImage($cover, $slug) ?? self::news();
    }

    public static function rasterOrFallback(?string $cover, string $fallback): string
    {
        $url = CmsMedia::url($cover);
        if (is_string($url) && $url !== '') {
            return $url;
        }

        return self::file($fallback);
    }

    public static function productPath(string $slug): string
    {
        return '/images/official/products/'.$slug.'.jpg';
    }

    public static function articlePath(string $slug): string
    {
        return '/images/official/articles/'.$slug.'.jpg';
    }

    public static function pagePath(string $slug): ?string
    {
        $map = [
            'about' => 'about',
            'sustainability' => 'sustain',
            'services' => 'pages/services',
            'careers' => 'pages/careers',
        ];
        $name = $map[$slug] ?? null;
        if ($name === null) {
            return null;
        }

        return '/images/official/'.$name.'.jpg';
    }

    private static function ownFile(string $dir, ?string $slug): ?string
    {
        $slug = is_string($slug) ? trim($slug) : '';
        if ($slug === '' || ! preg_match('/^[a-z0-9-]+$/', $slug)) {
            return null;
        }

        $relative = 'images/official/'.$dir.'/'.$slug.'.jpg';

        return is_file(public_path($relative)) ? asset($relative) : null;
    }

    private static function isSharedCover(?string $cover): bool
    {
        if (! is_string($cover) || trim($cover) === '') {
            return true;
        }

        $path = strtolower((string) (parse_url($cover, PHP_URL_PATH) ?: $cover));

        return (bool) preg_match('#/images/official/(?:cat-[a-z]+|news|about|hero|banner|sustain)\.(?:jpg|jpeg|png|webp)$#', $path);
    }

    private static function file(string $name): string
    {
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $relative = 'images/official/'.$name.'.'.$ext;
            if (is_file(public_path($relative))) {
                return asset($relative);
            }
        }

        return asset('images/official/'.$name.'.jpg');
    }
}
