<?php

declare(strict_types=1);

namespace App\Support\Shop;

use App\Enums\ProductKind;
use App\Models\Shop\Product;
use App\Models\Shop\ProductCategory;
use App\Support\AppModules;
use App\Support\Forum\ForumCatalog;
use App\Support\Shop\Fulfillment\VirtualCodeInventory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** 商品类型判定。非论坛商城类型一律按实物处理，保持纯电商行为不变。 */
final class ShopDigital
{
    public const MODE_CONTENT = 'content';

    public const MODE_CODE = 'code';

    public const DELIVERY = 'digital';

    public const MIXED = 'mixed';

    public static function kindOf(?Product $product): ProductKind
    {
        if (! $product || ! AppModules::hasForum()) {
            return ProductKind::Physical;
        }

        return ProductKind::tryFrom((string) $product->product_kind) ?? ProductKind::Physical;
    }

    public static function isDigital(?Product $product): bool
    {
        return self::kindOf($product)->isDigital();
    }

    public static function usesCodes(Product $product): bool
    {
        return self::kindOf($product) === ProductKind::Virtual && $product->virtual_mode === self::MODE_CODE;
    }

    /**
     * 列表可见范围：付费帖商品不进列表；纯电商隐藏遗留的数字商品。
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public static function scopeCatalog(Builder $query): Builder
    {
        if (AppModules::hasForum()) {
            return $query->where('product_kind', '!=', ProductKind::PaidThread->value);
        }

        return $query->where('product_kind', ProductKind::Physical->value);
    }

    /**
     * @param  Builder<ProductCategory>  $query
     * @return Builder<ProductCategory>
     */
    public static function scopeCategories(Builder $query): Builder
    {
        return AppModules::hasForum() ? $query : $query->where('slug', '!=', ForumCatalog::CATEGORY);
    }

    public static function url(Product $product): string
    {
        $prefix = ForumCatalog::THREAD_PREFIX;
        if (self::kindOf($product) === ProductKind::PaidThread && str_starts_with((string) $product->slug, $prefix)) {
            return route('front.forum.thread', ['id' => (int) substr((string) $product->slug, strlen($prefix))]);
        }

        return route('front.cms.products.show', ['slug' => $product->slug]);
    }

    /** @param  Collection<int, array<string, mixed>>  $lines */
    public static function cartMode(Collection $lines): string
    {
        if ($lines->isEmpty() || ! AppModules::hasForum()) {
            return ProductKind::Physical->value;
        }
        $digital = $lines->filter(fn (array $line): bool => self::isDigital($line['product']))->count();

        return match (true) {
            $digital === 0 => ProductKind::Physical->value,
            $digital === $lines->count() => self::DELIVERY,
            default => self::MIXED,
        };
    }

    /** @param  Collection<int, array<string, mixed>>  $lines */
    public static function hasDigital(Collection $lines): bool
    {
        return self::cartMode($lines) !== ProductKind::Physical->value;
    }

    /** @param  Collection<int, array<string, mixed>>  $lines */
    public static function physicalSubtotal(Collection $lines): float
    {
        return round((float) $lines->reject(fn (array $line): bool => self::isDigital($line['product']))->sum('line'), 2);
    }

    public static function allowsBackorder(Product $product): bool
    {
        return (bool) $product->backorder && ! self::isDigital($product);
    }

    public static function syncCodeStock(Product $product): void
    {
        if ($product->product_kind !== ProductKind::Virtual->value || $product->virtual_mode !== self::MODE_CODE) {
            return;
        }
        VirtualCodeInventory::sync([(int) $product->id]);
    }

    /** @param  list<string>  $codes */
    public static function importCodes(Product $product, array $codes): int
    {
        return VirtualCodeInventory::import($product, $codes);
    }
}
