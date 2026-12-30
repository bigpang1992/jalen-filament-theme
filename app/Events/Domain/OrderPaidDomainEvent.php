<?php

declare(strict_types=1);

namespace App\Events\Domain;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * 内部领域事件：订单支付成功（不受实时广播开关影响，始终派发）。
 */
final readonly class OrderPaidDomainEvent
{
    use Dispatchable;

    public function __construct(
        public int $orderId,
        public int $customerId,
        public string $orderNumber,
        public string $channel,
        public string $currency,
        public float $amount,
        public string $paidAt,
    ) {}
}
