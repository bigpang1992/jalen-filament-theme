<?php

declare(strict_types=1);

namespace App\Support\Shop\Payment;

use App\Enums\OrderStatus;
use App\Enums\Shop\PaymentIntentStatus;
use App\Events\Domain\OrderPaidDomainEvent;
use App\Models\Shop\Order;
use App\Models\Shop\ShopPaymentIntent;
use App\Support\Distribution\DistributionHooks;
use App\Support\Shared\BusinessEventLogger;
use App\Support\Shop\ShopFulfillment;
use App\Support\ShopCheckout;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/** 统一入账：先锁订单再锁支付单，(channel, transaction_id) 唯一约束兜底。 */
final class PaymentSettlement
{
    public static function settle(PaymentChannel $channel, PaymentReceipt $receipt): ShopPaymentIntent
    {
        $orderId = ShopPaymentIntent::query()
            ->where('reference', $receipt->reference)
            ->where('channel', $channel->name())
            ->value('order_id');
        if (! $orderId) {
            throw new PaymentException('unknown_reference', 404);
        }

        try {
            $intent = DB::transaction(fn (): ShopPaymentIntent => self::apply($channel, $receipt, (int) $orderId));
        } catch (UniqueConstraintViolationException) {
            throw new PaymentException('duplicate_transaction', 409);
        }

        self::fulfillPaid($intent);

        return $intent;
    }

    private static function apply(PaymentChannel $channel, PaymentReceipt $receipt, int $orderId): ShopPaymentIntent
    {
        $order = Order::withTrashed()->lockForUpdate()->findOrFail($orderId);
        $intent = ShopPaymentIntent::query()->where('reference', $receipt->reference)->lockForUpdate()->firstOrFail();

        self::assertAmount($intent, $order, $receipt);

        if ($intent->transaction_id !== null) {
            if (hash_equals((string) $intent->transaction_id, $receipt->transactionId)) {
                return $intent;
            }
            throw new PaymentException('already_settled', 409);
        }

        $reused = ShopPaymentIntent::query()
            ->where('channel', $channel->name())
            ->where('transaction_id', $receipt->transactionId)
            ->exists();
        if ($reused) {
            throw new PaymentException('duplicate_transaction', 409);
        }

        $applicable = ! $order->trashed() && ! $order->paid_at && $order->status !== OrderStatus::Cancelled;
        $intent->forceFill([
            'status' => $applicable ? PaymentIntentStatus::Paid : PaymentIntentStatus::Unapplied,
            'transaction_id' => $receipt->transactionId,
            'paid_at' => now(),
        ])->save();

        if (! $applicable) {
            LatePayments::handle($order, $intent, $channel);
            BusinessEventLogger::record('shop', 'payment.unapplied', [
                'order_id' => (int) $order->id,
                'intent_id' => (int) $intent->id,
                'channel' => $channel->name(),
            ], 'warning');

            return $intent;
        }

        self::cancelPending((int) $order->id);
        $order->forceFill(['payment_method' => $channel->name(), 'paid_at' => now()])->save();
        $order->payments()->update([
            'method' => $channel->method()->value,
            'provider' => $channel->name(),
            'reference' => $intent->reference,
        ]);
        ShopCheckout::addTrace($order, 'paid', '支付已完成');
        BusinessEventLogger::record('shop', 'payment.settled', [
            'order_id' => (int) $order->id,
            'intent_id' => (int) $intent->id,
            'channel' => $channel->name(),
            'amount' => round((float) $order->total_price, 2),
        ]);

        return $intent;
    }

    private static function fulfillPaid(ShopPaymentIntent $intent): void
    {
        if ($intent->status !== PaymentIntentStatus::Paid) {
            return;
        }

        $order = Order::query()->find($intent->order_id);
        if (! $order || ! $order->paid_at || $order->fulfilled_at) {
            return;
        }

        try {
            ShopFulfillment::fulfill($order);
        } catch (Throwable $e) {
            Log::error('shop.payment.fulfill_failed', [
                'order_id' => $order->id,
                'intent_id' => $intent->id,
                'error' => $e::class,
            ]);
            report($e);
        }

        $paidAt = $order->paid_at;
        $paidAtIso = $paidAt instanceof \DateTimeInterface
            ? $paidAt->format(\DateTimeInterface::ATOM)
            : now()->toIso8601String();

        try {
            DistributionHooks::afterOrderPaid($order);
        } catch (Throwable $e) {
            report($e);
        }

        try {
            event(new OrderPaidDomainEvent(
                orderId: (int) $order->id,
                customerId: (int) $order->customer_id,
                orderNumber: (string) $order->number,
                channel: (string) $intent->channel,
                currency: strtoupper((string) ($order->currency ?: 'USD')),
                amount: round((float) $order->total_price, 2),
                paidAt: $paidAtIso,
            ));
        } catch (Throwable $e) {
            report($e);
        }
    }

    public static function cancelPending(int $orderId): void
    {
        ShopPaymentIntent::query()
            ->where('order_id', $orderId)
            ->where('status', PaymentIntentStatus::Pending->value)
            ->update(['status' => PaymentIntentStatus::Cancelled->value]);
    }

    private static function assertAmount(ShopPaymentIntent $intent, Order $order, PaymentReceipt $receipt): void
    {
        $currency = strtoupper((string) $intent->currency);
        $expected = PaymentReceipt::minorUnits($intent->amount, $currency);
        if ($receipt->amountCents !== $expected || $expected !== PaymentReceipt::minorUnits($order->total_price, $currency)) {
            throw new PaymentException('amount_mismatch', 422);
        }
        if (strtoupper($receipt->currency) !== $currency || strtoupper((string) $order->currency) !== $currency) {
            throw new PaymentException('currency_mismatch', 422);
        }
    }
}
