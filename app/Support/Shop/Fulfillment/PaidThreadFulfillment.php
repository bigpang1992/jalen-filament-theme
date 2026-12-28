<?php

declare(strict_types=1);

namespace App\Support\Shop\Fulfillment;

use App\Enums\ProductKind;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\OrderItem;
use App\Models\Shop\Product;
use App\Support\Forum\ForumPaidThreads;

final class PaidThreadFulfillment implements FulfillmentStrategy
{
    public function kind(): ProductKind
    {
        return ProductKind::PaidThread;
    }

    public function reserve(Order $order, OrderItem $item, Product $product): void
    {
        ForumPaidThreads::assertNoPendingOrder((int) $order->customer_id, (int) $product->id, (int) $order->id);
    }

    public function deliver(Customer $customer, OrderItem $item, Product $product, float $paid): string
    {
        return (string) ForumPaidThreads::grant($customer, $product, $item, $paid)->thread_id;
    }

    public function revoke(array $itemIds): void
    {
        ForumPaidThreads::revokeForItems($itemIds);
    }
}
