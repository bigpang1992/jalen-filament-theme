<?php

namespace App\Support;

use App\Models\Shop\Product;

final class ShopPlaceholder
{
    public static function hero(): string
    {
        return asset('images/shop/hero.svg');
    }

    public static function product(?Product $product): string
    {
        if ($product) {
            $media = $product->getFirstMediaUrl('product-images');
            if (is_string($media) && $media !== '') {
                return $media;
            }

            $slug = (string) $product->productCategories->first()?->slug;

            return self::category($slug !== '' ? $slug : 'home-living');
        }

        return self::category('home-living');
    }

    public static function category(string $slug): string
    {
        $allowed = ['home-living', 'apparel', 'digital', 'food', 'toys'];
        if (! in_array($slug, $allowed, true)) {
            $slug = 'home-living';
        }

        return asset('images/shop/'.$slug.'.svg');
    }
}
