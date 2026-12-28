<?php

declare(strict_types=1);

namespace App\Support\Shop\Fulfillment;

use App\Enums\ProductKind;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\OrderItem;
use App\Models\Shop\Product;
use App\Support\Forum\ForumAccess;
use App\Support\Shop\ShopDigital;

final class VirtualFulfillment implements FulfillmentStrategy
{
    public function kind(): ProductKind
    {
        return ProductKind::Virtual;
    }

    public function reserve(Order $order, OrderItem $item, Product $product): void
    {
        if (ShopDigital::usesCodes($product)) {
            VirtualCodeStock::reserve($product, $item);

            return;
        }
        $this->content($product);
    }

    public function deliver(Customer $customer, OrderItem $item, Product $product, float $paid): string
    {
        return VirtualCodeStock::isCodeItem($product, $item) ? VirtualCodeStock::issue($product, $item) : $this->content($product);
    }

    public function revoke(array $itemIds): void
    {
        VirtualCodeStock::release($itemIds);
    }

    private function content(Product $product): string
    {
        $content = trim((string) $product->virtual_content);
        if ($content === '') {
            ForumAccess::fail('forum_commerce.error_no_content');
        }

        return (string) $product->virtual_content;
    }
}
