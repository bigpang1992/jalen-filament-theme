<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\Domain\OrderPaidDomainEvent;
use App\Events\OrderPaid;
use App\Support\MarketRegion;
use Throwable;

/**
 * 将内部领域事件转发至 WebSocket 广播频道（仅开启实时广播时生效）。
 */
final class BroadcastOrderPaidListener
{
    public function handle(OrderPaidDomainEvent $event): void
    {
        if (! MarketRegion::isRealtimeEnabled()) {
            return;
        }

        try {
            event(new OrderPaid(
                customerId: $event->customerId,
                orderNumber: $event->orderNumber,
                channel: $event->channel,
                currency: $event->currency,
                amount: $event->amount,
                paidAt: $event->paidAt,
            ));
        } catch (Throwable $e) {
            report($e);
        }
    }
}
