<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Shop\Order;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

/**
 * 订单支付成功事件：启用 Reverb/Pusher 广播驱动时推送给下单会员私有频道。
 */
final class OrderPaid implements ShouldBroadcast
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public readonly int $customerId,
        public readonly string $orderNumber,
        public readonly string $channel,
        public readonly string $currency,
        public readonly float $amount,
        public readonly string $paidAt,
    ) {}

    public static function fromOrder(Order $order, string $channel): self
    {
        $paidAt = $order->paid_at;
        $paidAtIso = match (true) {
            $paidAt instanceof \DateTimeInterface => $paidAt->format(\DateTimeInterface::ATOM),
            is_string($paidAt) && trim($paidAt) !== '' => Carbon::parse($paidAt)->toIso8601String(),
            default => now()->toIso8601String(),
        };

        return new self(
            customerId: (int) $order->customer_id,
            orderNumber: (string) $order->number,
            channel: $channel,
            currency: strtoupper((string) ($order->currency ?: 'USD')),
            amount: round((float) $order->total_price, 2),
            paidAt: $paidAtIso,
        );
    }

    /** @return array<int, PrivateChannel> */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('shop.customer.'.$this->customerId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'shop.order.paid';
    }

    /** @return array<string, int|float|string> */
    public function broadcastWith(): array
    {
        return [
            'order_number' => $this->orderNumber,
            'channel' => $this->channel,
            'currency' => $this->currency,
            'amount' => $this->amount,
            'paid_at' => $this->paidAt,
        ];
    }
}
