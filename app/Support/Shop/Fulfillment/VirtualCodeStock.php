<?php

declare(strict_types=1);

namespace App\Support\Shop\Fulfillment;

use App\Enums\Shop\CodeRefundPolicy;
use App\Models\Shop\OrderItem;
use App\Models\Shop\Product;
use App\Models\Shop\ShopVirtualCode;
use App\Support\Shop\ShopDigital;
use Illuminate\Validation\ValidationException;

final class VirtualCodeStock
{
    public static function reserve(Product $product, OrderItem $item): void
    {
        Product::query()->whereKey($product->id)->lockForUpdate()->value('id');
        $missing = (int) $item->qty - self::heldCount($item, true);
        if ($missing > 0) {
            self::claim($product, $item, $missing);
        }
        VirtualCodeInventory::sync([(int) $product->id]);
    }

    public static function isCodeItem(Product $product, OrderItem $item): bool
    {
        return ShopDigital::usesCodes($product) || self::heldCount($item) > 0;
    }

    public static function issue(Product $product, OrderItem $item): string
    {
        self::reserve($product, $item);
        $codes = ShopVirtualCode::query()
            ->where('order_item_id', $item->id)
            ->whereNull('revoked_at')
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['id', 'code']);
        ShopVirtualCode::query()->whereKey($codes->modelKeys())->whereNull('issued_at')->update(['issued_at' => now()]);

        return $codes->pluck('code')->implode("\n");
    }

    public static function markViewed(int $itemId): void
    {
        ShopVirtualCode::query()->where('order_item_id', $itemId)->whereNull('viewed_at')->update(['viewed_at' => now()]);
    }

    /** @param  list<int>  $itemIds */
    public static function release(array $itemIds): void
    {
        if ($itemIds === []) {
            return;
        }
        $productIds = OrderItem::query()->whereKey($itemIds)->pluck('product_id')->map(fn ($id): int => (int) $id)->unique()->values()->all();
        $policies = Product::query()->whereKey($productIds)->orderBy('id')->lockForUpdate()->pluck('code_refund_policy', 'id');
        $codes = ShopVirtualCode::query()
            ->whereIn('order_item_id', $itemIds)
            ->whereNull('revoked_at')
            ->lockForUpdate()
            ->get(['id', 'product_id', 'issued_at', 'viewed_at']);
        if ($codes->isEmpty()) {
            return;
        }

        $productIds = $codes->pluck('product_id')->map(fn ($id): int => (int) $id)->unique()->values()->all();
        $restock = [];
        $void = [];
        foreach ($codes as $code) {
            $policy = CodeRefundPolicy::resolve($policies[$code->product_id] ?? null);
            $reusable = $code->issued_at === null || ($code->viewed_at === null && $policy === CodeRefundPolicy::Restock);
            $reusable ? $restock[] = $code->id : $void[] = $code->id;
        }

        if ($restock !== []) {
            ShopVirtualCode::query()->whereKey($restock)->update(['order_item_id' => null, 'issued_at' => null, 'viewed_at' => null]);
        }
        if ($void !== []) {
            ShopVirtualCode::query()->whereKey($void)->update(['revoked_at' => now()]);
        }
        VirtualCodeInventory::sync($productIds);
    }

    private static function heldCount(OrderItem $item, bool $lock = false): int
    {
        return ShopVirtualCode::query()
            ->where('order_item_id', $item->id)
            ->whereNull('revoked_at')
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->count();
    }

    private static function claim(Product $product, OrderItem $item, int $qty): void
    {
        $ids = ShopVirtualCode::query()
            ->available()
            ->where('product_id', $product->id)
            ->orderBy('id')
            ->limit($qty)
            ->lockForUpdate()
            ->pluck('id')
            ->all();
        if (count($ids) < $qty) {
            self::short($product);
        }

        $claimed = ShopVirtualCode::query()->available()->whereKey($ids)->update(['order_item_id' => $item->id]);
        if ($claimed !== $qty) {
            self::short($product);
        }
    }

    private static function short(Product $product): never
    {
        throw ValidationException::withMessages(['cart' => __('front.shop.stock_short', ['name' => $product->name])]);
    }
}
