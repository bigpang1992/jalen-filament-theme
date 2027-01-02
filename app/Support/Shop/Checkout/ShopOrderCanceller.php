<?php

declare(strict_types=1);

namespace App\Support\Shop\Checkout;

use App\Enums\OrderStatus;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\OrderItem;
use App\Models\Shop\ShopAfterSale;
use App\Models\Shop\ShopCoupon;
use App\Models\Shop\ShopCouponUsage;
use App\Models\Shop\ShopGroupMember;
use App\Models\Shop\ShopWalletLog;
use App\Support\Distribution\DistributionHooks;
use App\Support\Shared\BusinessEventLogger;
use App\Support\Shop\Payment\ShopPayments;
use App\Support\Shop\ShopForumCheckout;
use App\Support\Shop\ShopOrderAllocation;
use App\Support\Shop\ShopOrderRewards;
use App\Support\Shop\ShopOrderStock;
use App\Support\Shop\ShopRefunds;
use App\Support\ShopCheckout;
use App\Support\ShopPoints;
use App\Support\ShopWallet;
use Illuminate\Support\Facades\DB;

final class ShopOrderCanceller
{
    public static function cancel(Order $order, string $trace = '订单已取消'): void
    {
        DB::transaction(function () use ($order, $trace): void {
            $order = Order::query()->with(['orderItems', 'customer'])->lockForUpdate()->find($order->id);
            if (! $order || $order->status === OrderStatus::Cancelled) {
                return;
            }

            ShopOrderStock::restore($order, $order->orderItems->reject(fn (OrderItem $item): bool => $item->isRefunded()));

            if ($order->paid_at && $order->customer && $order->customer->isMember()) {
                $alreadyRefunded = ShopWalletLog::query()
                    ->where('order_id', $order->id)
                    ->where('reason', 'refund')
                    ->exists();
                if (ShopPayments::isRefundable($order) && ! $alreadyRefunded) {
                    ShopWallet::add($order->customer, max(0.0, (float) $order->total_price - ShopOrderAllocation::refundedTotal($order)), 'refund', $order->id);
                }
            }

            if ((int) $order->points_used > 0 && $order->customer) {
                ShopPoints::add($order->customer, ShopOrderRewards::remainingPoints($order), 'refund', $order->id);
            }
            ShopOrderRewards::clawbackAllPoints($order);

            $usage = ShopCouponUsage::query()->where('order_id', $order->id)->first();
            if ($usage) {
                $owner = $usage->customer_id ? Customer::query()->find($usage->customer_id) : null;
                if ($owner && $owner->isMember()) {
                    $usage->forceFill(['order_id' => null, 'used_at' => null])->save();
                } else {
                    $coupon = ShopCoupon::query()->find($usage->coupon_id);
                    $usage->delete();
                    if ($coupon && (int) $coupon->claimed > 0) {
                        $coupon->decrement('claimed');
                    }
                }
            }

            ShopGroupMember::query()->where('order_id', $order->id)->delete();
            ShopForumCheckout::onCancelled($order);
            DistributionHooks::afterOrderCancelled($order, $trace);

            $order->update(['status' => OrderStatus::Cancelled]);
            ShopCheckout::addTrace($order, 'cancelled', $trace);
            BusinessEventLogger::record('shop', 'order.cancelled', [
                'order_id' => (int) $order->id,
            ]);
        });
    }

    public static function settleAfterSale(ShopAfterSale $sale): void
    {
        $sale->loadMissing('order');
        if (! $sale->order || $sale->status === 'rejected') {
            return;
        }

        if (ShopRefunds::handlesItem($sale)) {
            ShopRefunds::settleItemSale($sale);

            return;
        }
        if ($sale->order->status !== OrderStatus::Cancelled) {
            self::cancel($sale->order, '售后已完成');
        }
        if ($sale->status !== 'completed') {
            $sale->forceFill(['status' => 'completed'])->save();
        }
        BusinessEventLogger::record('shop', 'after_sale.settled', [
            'order_id' => (int) $sale->order->id,
            'after_sale_id' => (int) $sale->id,
        ]);
    }
}
