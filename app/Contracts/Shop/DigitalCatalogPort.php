<?php

declare(strict_types=1);

namespace App\Contracts\Shop;

use App\Models\Shop\Order;

/**
 * 论坛数字内容与电商隐藏商品/购物车/订单之间的防腐端口。
 */
interface DigitalCatalogPort
{
    public function syncPaidThreadProduct(int $threadId, ?int $existingProductId, string $title, float $price, string $excerpt): int;

    public function deletePaidThreadProduct(int $productId): void;

    public function hasOrdersForProduct(int $productId): bool;

    public function hasPendingOrder(int $customerId, int $productId, int $exceptOrderId): bool;

    public function startSingleProductCheckout(int $productId): void;

    public function isUnbackedDemoOrder(?Order $order): bool;
}
