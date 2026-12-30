<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Shop\Order;
use App\Models\Shop\ShopAfterSale;
use App\Models\Shop\ShopOrderTrace;
use App\Support\Shop\Checkout\ShopCheckoutQuote;
use App\Support\Shop\Checkout\ShopOrderCanceller;
use App\Support\Shop\Checkout\ShopOrderCreator;
use App\Support\Shop\Checkout\ShopOrderRewarder;
use App\Support\Shop\ShopFulfillment;
use Illuminate\Support\Collection;

/**
 * 结算门面：将计价、下单、取消/售后、签收返奖委托给 Checkout 子域服务。
 */
final class ShopCheckout
{
    /**
     * @param  Collection<int, array<string, mixed>>|null  $lines
     * @return array{subtotal: float, shipping: float, coupon: float, points: float, tax: float, tax_rate: float, payable: float, coupon_code: string, points_used: int, forum_credits: float, forum_credits_used: int}
     */
    public static function quote(?string $couponCode = null, int $points = 0, ?string $deliveryType = null, ?int $forumCredits = null, ?Collection $lines = null): array
    {
        return ShopCheckoutQuote::calculate($couponCode, $points, $deliveryType, $forumCredits, $lines);
    }

    public static function issueIdempotencyKey(): string
    {
        return ShopCheckoutIdempotency::issueForCheckout();
    }

    public static function findPlaced(string $idempotencyKey): ?Order
    {
        return ShopCheckoutIdempotency::findPlaced($idempotencyKey);
    }

    /** @param  array<string, mixed>  $data */
    public static function place(array $data): Order
    {
        return ShopOrderCreator::place($data);
    }

    public static function markPaidDemo(Order $order): void
    {
        if ($order->paid_at || $order->status === OrderStatus::Cancelled) {
            return;
        }
        $order->forceFill([
            'payment_method' => PaymentMethod::DemoOnline->value,
            'paid_at' => now(),
        ])->save();

        $order->payments()->update([
            'method' => PaymentMethod::DemoOnline,
            'reference' => 'PAY-'.$order->number,
        ]);
        ShopFulfillment::fulfill($order);
    }

    public static function cancel(Order $order, string $trace = '订单已取消'): void
    {
        ShopOrderCanceller::cancel($order, $trace);
    }

    public static function settleAfterSale(ShopAfterSale $sale): void
    {
        ShopOrderCanceller::settleAfterSale($sale);
    }

    public static function addTrace(Order $order, string $status, string $content): void
    {
        ShopOrderTrace::query()->create([
            'order_id' => $order->id,
            'status' => $status,
            'content' => $content,
            'happened_at' => now(),
        ]);
    }

    public static function rewardOnDelivered(Order $order): void
    {
        ShopOrderRewarder::rewardOnDelivered($order);
    }
}
