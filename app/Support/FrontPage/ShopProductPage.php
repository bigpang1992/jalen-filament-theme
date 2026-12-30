<?php

declare(strict_types=1);

namespace App\Support\FrontPage;

use App\Models\Comment;
use App\Models\Shop\Product;
use App\Models\Shop\ShopGroup;
use App\Models\Shop\ShopSeckill;
use App\Support\FrontJsonLd;
use App\Support\Shop\ShopDigital;
use App\Support\Shop\ShopReviews;
use App\Support\ShopCatalog;
use App\Support\ShopMember;
use App\Support\ShopMoney;
use App\Support\ShopPlaceholder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

/** 商品详情的标题、规格、价格与结构化数据。 */
final class ShopProductPage
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function build(array $data): array
    {
        /** @var Product $product */
        $product = $data['product'];
        /** @var ShopSeckill|null $seckill */
        $seckill = $data['seckill'] ?? null;
        $gallery = $data['gallery'] ?? [];
        $slug = (string) $product->slug;
        $native = app()->getLocale() === 'zh_CN';

        $name = ShopCatalog::productName($slug, $product->name);
        $excerpt = ShopCatalog::productExcerpt($slug, strip_tags((string) $product->description));
        $skus = ShopDigital::usesCodes($product) ? collect() : $product->skus->where('is_visible', true);
        $basePrice = $seckill->price ?? ($skus->first()->price ?? $product->price);
        $memberPrice = (! $seckill && ShopMember::check() && $product->member_price)
            ? min((float) $basePrice, (float) $product->member_price)
            : null;
        $displayPrice = $memberPrice ?? $basePrice;
        $displayStock = $seckill->qty ?? ($skus->isNotEmpty() ? $skus->sum('qty') : $product->qty);
        $mainImage = ($gallery[0] ?? null) ?: ShopPlaceholder::product($product);

        $brandName = $product->relationLoaded('brand') && $product->brand !== null
            ? ShopCatalog::brandName((string) $product->brand->slug, (string) $product->brand->name)
            : null;

        return [
            'name' => $name,
            'excerpt' => $excerpt,
            'title' => $native ? ($product->seo_title ?: $name) : $name,
            'description' => $native ? ($product->seo_description ?: $excerpt) : $excerpt,
            'category' => $product->productCategories->first(),
            'catalogBody' => ! $native && ShopCatalog::hasProduct($slug),
            'productKind' => ShopDigital::kindOf($product),
            'skus' => $skus,
            'basePrice' => $basePrice,
            'memberPrice' => $memberPrice,
            'displayPrice' => $displayPrice,
            'displayStock' => $displayStock,
            'mainImage' => $mainImage,
            'ogImage' => $mainImage,
            'ogType' => 'product',
            'jsonLd' => FrontJsonLd::product(
                $name,
                (string) $excerpt,
                url()->current(),
                $mainImage,
                (float) $displayPrice,
                ShopMoney::code(),
                $product->sku ? (string) $product->sku : null,
                (int) $displayStock > 0,
                $brandName,
            ),
            'attrs' => ($product->productAttributes ?? collect())->filter(fn ($row) => $row->attribute && $row->attribute->is_visible),
            'forumNames' => self::reviewNames($data['reviews']),
            'groupCounts' => self::groupCounts($data['openGroups']),
        ];
    }

    /**
     * @param  EloquentCollection<int, Comment>  $reviews
     * @return array<int|string, string>
     */
    private static function reviewNames(EloquentCollection $reviews): array
    {
        $reviews->loadMissing('customer');

        return ShopReviews::forumNames($reviews);
    }

    /**
     * @param  EloquentCollection<int, ShopGroup>  $groups
     * @return array<int, int>
     */
    private static function groupCounts(EloquentCollection $groups): array
    {
        if ($groups->isEmpty()) {
            return [];
        }

        return $groups->loadCount('members')
            ->mapWithKeys(static fn ($group): array => [(int) $group->id => (int) $group->members_count])
            ->all();
    }
}
