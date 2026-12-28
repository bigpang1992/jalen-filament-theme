<?php

declare(strict_types=1);

namespace App\Support\Shop;

use App\Models\Shop\Order;
use App\Models\Shop\OrderItem;

/** 按订单行原价占比分摊实付金额，运费不参与分摊。 */
final readonly class ShopOrderAllocation
{
    private function __construct(
        private float $gross,
        private float $net,
        private float $refundable,
    ) {}

    public static function for(Order $order): self
    {
        $order->loadMissing('orderItems');
        $gross = (float) $order->orderItems->sum(fn (OrderItem $item): float => self::lineGross($item));
        $tax = max(0.0, (float) $order->tax_amount);
        $shipping = max(0.0, (float) $order->shipping_price);
        $net = max(0.0, (float) $order->total_price - $tax - $shipping);
        $taxBase = $net + $shipping;
        $goodsTax = $taxBase > 0 ? $tax * $net / $taxBase : 0.0;

        return new self($gross, $net, $net + $goodsTax);
    }

    /** 不含税费的行实付，用于作者分成。 */
    public function netOf(OrderItem $item): float
    {
        return $this->share($item, min($this->net, $this->gross));
    }

    /** 含商品部分税费的行实付，用于按行退款。 */
    public function refundableOf(OrderItem $item): float
    {
        return $this->share($item, $this->refundable);
    }

    /** 已退款行累计应分摊的整数份额，逐行退款时不会因取整漂移。 */
    public function refundedUnits(Order $order, int $pool): int
    {
        if ($pool <= 0 || $this->gross <= 0) {
            return 0;
        }
        $refunded = (float) $order->orderItems->sum(fn (OrderItem $item): float => $item->isRefunded() ? self::lineGross($item) : 0.0);

        return min($pool, (int) floor($pool * $refunded / $this->gross + 1e-9));
    }

    public static function refundedTotal(Order $order): float
    {
        return round((float) $order->orderItems->sum(fn (OrderItem $item): float => $item->isRefunded() ? (float) $item->refund_amount : 0.0), 2);
    }

    private function share(OrderItem $item, float $pool): float
    {
        if ($this->gross <= 0) {
            return 0.0;
        }

        return round($pool * self::lineGross($item) / $this->gross, 2);
    }

    private static function lineGross(OrderItem $item): float
    {
        return (float) $item->unit_price * (int) $item->qty;
    }
}
