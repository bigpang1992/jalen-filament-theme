<?php

declare(strict_types=1);

namespace App\Support\Shop;

use App\Contracts\Shop\DigitalCatalogPort;
use App\Enums\OrderStatus;
use App\Enums\ProductKind;
use App\Models\Shop\Order;
use App\Models\Shop\OrderItem;
use App\Models\Shop\Product;
use App\Support\Shop\Payment\ShopPayments;
use App\Support\ShopCart;
use App\Support\TableExists;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class ShopDigitalCatalogService implements DigitalCatalogPort
{
    private const STOCK = 1000000;

    public function syncPaidThreadProduct(int $threadId, ?int $existingProductId, string $title, float $price, string $excerpt): int
    {
        $product = $existingProductId ? Product::query()->find($existingProductId) : null;
        $product ??= new Product([
            'slug' => 'forum-thread-'.$threadId,
            'sku' => 'FORUMTHREAD'.$threadId,
            'qty' => self::STOCK,
            'is_visible' => false,
            'type' => 'downloadable',
            'requires_shipping' => false,
            'published_at' => today(),
            'product_kind' => ProductKind::PaidThread->value,
        ]);
        $product->fill([
            'name' => $title,
            'price' => $price,
            'description' => e($excerpt),
        ])->save();

        $productId = (int) $product->id;
        if (TableExists::has('forum_commerce_bindings')) {
            $now = now();
            DB::table('forum_commerce_bindings')->upsert(
                [[
                    'bindable_type' => 'paid_thread',
                    'bindable_id' => $threadId,
                    'external_product_id' => $productId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]],
                ['bindable_type', 'bindable_id'],
                ['external_product_id', 'updated_at'],
            );
        }

        return $productId;
    }

    public function deletePaidThreadProduct(int $productId): void
    {
        if ($productId <= 0) {
            return;
        }
        Product::query()
            ->whereKey($productId)
            ->where('product_kind', ProductKind::PaidThread->value)
            ->delete();
        if (TableExists::has('forum_commerce_bindings')) {
            DB::table('forum_commerce_bindings')
                ->where('bindable_type', 'paid_thread')
                ->where('external_product_id', $productId)
                ->delete();
        }
    }

    public function hasOrdersForProduct(int $productId): bool
    {
        return $productId > 0 && OrderItem::query()->where('product_id', $productId)->exists();
    }

    public function hasPendingOrder(int $customerId, int $productId, int $exceptOrderId): bool
    {
        return OrderItem::query()
            ->where('product_id', $productId)
            ->where('order_id', '!=', $exceptOrderId)
            ->whereHas('order', fn (Builder $order) => $order
                ->where('customer_id', $customerId)
                ->whereNull('paid_at')
                ->where('status', '!=', OrderStatus::Cancelled->value))
            ->exists();
    }

    public function startSingleProductCheckout(int $productId): void
    {
        $product = Product::query()->findOrFail($productId);
        $key = ShopCart::lineKey((int) $product->id, null, null, null);
        ShopCart::update($key, 0);
        ShopCart::add($product);
        ShopCart::selectOnly($key);
    }

    public function isUnbackedDemoOrder(?Order $order): bool
    {
        return $order !== null && ShopPayments::isUnbackedDemo($order);
    }
}
