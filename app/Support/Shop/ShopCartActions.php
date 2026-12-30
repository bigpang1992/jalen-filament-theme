<?php

declare(strict_types=1);

namespace App\Support\Shop;

use App\Models\Shop\Product;
use App\Models\Shop\ProductSku;
use App\Models\Shop\ShopFavorite;
use App\Models\Shop\ShopGroup;
use Illuminate\Support\Str;

final class ShopCartActions
{
    public static function startGroup(Product $product, ?ProductSku $sku, int $leaderId): ShopGroup
    {
        return ShopGroup::query()->create([
            'number' => 'GP'.now()->format('ymdHis').Str::upper(Str::random(3)),
            'product_id' => $product->id,
            'sku_id' => $sku?->id,
            'leader_id' => $leaderId,
            'need_size' => max(2, (int) $product->group_size),
            'price' => $product->group_price ?: $product->price,
            'status' => 'open',
            'expires_at' => now()->addDay(),
        ]);
    }

    public static function toggleFavorite(int $customerId, int $productId): bool
    {
        $existing = ShopFavorite::query()
            ->where('customer_id', $customerId)
            ->where('product_id', $productId)
            ->first();
        if ($existing) {
            $existing->delete();

            return false;
        }

        ShopFavorite::query()->create([
            'customer_id' => $customerId,
            'product_id' => $productId,
        ]);

        return true;
    }
}
