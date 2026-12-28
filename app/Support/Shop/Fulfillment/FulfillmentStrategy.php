<?php

declare(strict_types=1);

namespace App\Support\Shop\Fulfillment;

use App\Enums\ProductKind;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\OrderItem;
use App\Models\Shop\Product;

/** 数字商品履约策略。所有方法都在调用方事务内执行。 */
interface FulfillmentStrategy
{
    public function kind(): ProductKind;

    /** 下单时预占或校验可用量，不足时抛出 ValidationException。 */
    public function reserve(Order $order, OrderItem $item, Product $product): void;

    /** 返回交付内容；失败时抛出异常，由调度器回滚并记录。 */
    public function deliver(Customer $customer, OrderItem $item, Product $product, float $paid): string;

    /** @param  list<int>  $itemIds */
    public function revoke(array $itemIds): void;
}
