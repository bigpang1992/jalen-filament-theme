<?php

namespace App\Support;

use App\Models\Shop\Product;
use App\Support\Forum\ForumCatalog;

final class ShopPlaceholder
{
    /** @var array<string, string> */
    private const FALLBACKS = [
        'banners/hero-2.jpg' => 'banners/hero-1.jpg',
        'banners/hero-4.jpg' => 'categories/toys.jpg',
        'banners/promo-digital.jpg' => 'categories/digital.jpg',
        'categories/cables.jpg' => 'categories/digital.jpg',
        'products/usb-c-cable.jpg' => 'products/phone-stand.jpg',
        'products/usb-c-cable-2.jpg' => 'products/phone-stand-2.jpg',
    ];

    public static function hero(): string
    {
        return self::shopAsset('banners/hero-1.jpg');
    }

    /**
     * @return list<string>
     */
    public static function gallery(?Product $product): array
    {
        if (! $product) {
            return [self::category('home-living')];
        }

        $urls = [];
        foreach ($product->getMedia('product-images') as $media) {
            $url = $media->getUrl();
            if (is_string($url) && $url !== '' && ! self::isSvg($url)) {
                $urls[] = $url;
            }
        }

        if ($urls !== []) {
            return $urls;
        }

        $files = self::productFiles((string) $product->slug);
        if ($files !== []) {
            return array_map(fn (string $relative): string => self::shopAsset($relative), $files);
        }

        return [self::product($product)];
    }

    public static function product(?Product $product): string
    {
        if ($product) {
            $media = $product->getFirstMediaUrl('product-images');
            if (is_string($media) && $media !== '' && ! self::isSvg($media)) {
                return $media;
            }

            $files = self::productFiles((string) $product->slug);
            if ($files !== []) {
                return self::shopAsset($files[0]);
            }

            $slug = (string) $product->productCategories->first()?->slug;

            return self::category($slug !== '' ? $slug : 'home-living');
        }

        return self::category('home-living');
    }

    public static function category(string $slug): string
    {
        $relative = 'categories/'.$slug.'.jpg';
        if (self::resolvedRelative($relative) !== null) {
            return self::shopAsset($relative);
        }

        $parents = [
            'towels' => 'home-living',
            'storage' => 'home-living',
            'bags' => 'apparel',
            'cables' => 'digital',
            'tea' => 'food',
            'blocks' => 'toys',
            ForumCatalog::CATEGORY => 'digital',
        ];
        $fallback = $parents[$slug] ?? 'home-living';

        return self::shopAsset('categories/'.$fallback.'.jpg');
    }

    public static function article(string $slug): ?string
    {
        $relative = 'articles/'.$slug.'.jpg';
        if (! is_file(public_path('images/shop/'.$relative))) {
            return null;
        }

        return asset('images/shop/'.$relative);
    }

    public static function brand(string $slug): ?string
    {
        $relative = 'brands/'.$slug.'.jpg';
        if (! is_file(public_path('images/shop/'.$relative))) {
            return null;
        }

        return asset('images/shop/'.$relative);
    }

    public static function bannerUrl(?string $image): string
    {
        $image = trim((string) $image);
        if ($image === '' || self::isSvg($image)) {
            return self::hero();
        }

        $relative = self::shopRelativeFromUrl($image);
        if ($relative !== null) {
            return self::shopAsset($relative);
        }

        if (str_starts_with($image, 'http://') || str_starts_with($image, 'https://') || str_starts_with($image, '/')) {
            return $image;
        }

        return asset('storage/'.$image);
    }

    /**
     * @return list<string>
     */
    public static function productFiles(string $slug): array
    {
        $files = [];
        foreach ([$slug.'.jpg', $slug.'-2.jpg'] as $name) {
            $resolved = self::resolvedRelative('products/'.$name);
            if ($resolved !== null) {
                $files[] = $resolved;
            }
        }

        return $files;
    }

    public static function shopAsset(string $relative): string
    {
        $resolved = self::resolvedRelative($relative) ?? 'categories/home-living.jpg';

        return asset('images/shop/'.$resolved);
    }

    private static function resolvedRelative(string $relative): ?string
    {
        $relative = ltrim(str_replace('\\', '/', $relative), '/');
        if (self::isSvg($relative)) {
            return null;
        }
        if (is_file(public_path('images/shop/'.$relative))) {
            return $relative;
        }

        $fallback = self::FALLBACKS[$relative] ?? null;
        if (! is_string($fallback) || self::isSvg($fallback) || ! is_file(public_path('images/shop/'.$fallback))) {
            return null;
        }

        return $fallback;
    }

    private static function shopRelativeFromUrl(string $image): ?string
    {
        $path = parse_url($image, PHP_URL_PATH);
        $path = is_string($path) ? $path : $image;
        $path = str_replace('\\', '/', $path);
        if (! preg_match('#(?:^|/)images/shop/(.+)$#', $path, $match)) {
            return null;
        }

        return $match[1];
    }

    private static function isSvg(string $path): bool
    {
        return str_ends_with(strtolower(parse_url($path, PHP_URL_PATH) ?: $path), '.svg');
    }
}
