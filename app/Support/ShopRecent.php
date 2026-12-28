<?php

namespace App\Support;

use App\Models\Shop\Product;
use App\Support\Shop\ShopDigital;
use Illuminate\Support\Collection;

final class ShopRecent
{
    private const KEY = 'shop_recent';

    public static function remember(int $productId): void
    {
        $ids = array_values(array_unique(array_merge([$productId], array_map('intval', (array) session(self::KEY, [])))));
        session([self::KEY => array_slice($ids, 0, 8)]);
    }

    /**
     * @return Collection<int, Product>
     */
    public static function products(?int $exceptId = null): Collection
    {
        $ids = array_map('intval', (array) session(self::KEY, []));
        if ($exceptId) {
            $ids = array_values(array_filter($ids, fn (int $id): bool => $id !== $exceptId));
        }
        if ($ids === [] || ! TableExists::has('products')) {
            return collect();
        }

        $rows = ShopDigital::scopeCatalog(Product::query())->where('is_visible', true)->whereIn('id', $ids)->get()->keyBy('id');

        return collect($ids)->map(fn (int $id) => $rows->get($id))->filter()->values();
    }
}
