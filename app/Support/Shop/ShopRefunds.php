<?php

declare(strict_types=1);

namespace App\Support\Shop;

use App\Enums\OrderStatus;
use App\Models\Shop\Order;
use App\Models\Shop\OrderItem;
use App\Models\Shop\ShopAfterSale;
use App\Support\AppModules;
use App\Support\Distribution\DistributionHooks;
use App\Support\Shop\Payment\ShopPayments;
use App\Support\ShopCheckout;
use App\Support\ShopWallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ShopRefunds
{
    public const ITEM_REFUND = 'item_refund';

    public static function refundItem(int $orderId, int $itemId): ?OrderItem
    {
        return DB::transaction(function () use ($orderId, $itemId): ?OrderItem {
            $order = Order::query()->lockForUpdate()->find($orderId);
            if (! $order || $order->status === OrderStatus::Cancelled) {
                return null;
            }
            $order->load(['orderItems', 'customer']);
            $item = $order->orderItems->firstWhere('id', $itemId);
            if (! $item) {
                throw ValidationException::withMessages(['order_item_id' => __('forum_commerce.error_item')]);
            }
            if ($item->isRefunded()) {
                return $item;
            }
            if (! $order->paid_at) {
                throw ValidationException::withMessages(['order_item_id' => __('forum_commerce.error_unpaid')]);
            }

            $remaining = max(0.0, round((float) $order->total_price - ShopOrderAllocation::refundedTotal($order), 2));
            $amount = min($remaining, ShopOrderAllocation::for($order)->refundableOf($item));

            if ($amount > 0 && $order->customer?->isMember() && ShopPayments::isRefundable($order)) {
                ShopWallet::add($order->customer, $amount, self::ITEM_REFUND, (int) $order->id);
            }
            ShopOrderStock::restore($order, [$item]);
            ShopFulfillment::revokeItems([$item]);
            $item->forceFill(['refunded_at' => now(), 'refund_amount' => $amount])->save();
            ShopOrderRewards::onItemRefunded($order, $item);
            DistributionHooks::afterItemRefunded($order, $item);
            ShopCheckout::addTrace($order, 'item_refunded', mb_substr('商品已退款：'.$item->product_name, 0, 200));

            if ($order->orderItems->every(fn (OrderItem $line): bool => $line->isRefunded())) {
                ShopCheckout::cancel($order, '售后已完成');
            } elseif ($order->fulfilled_at && $order->delivery_type === ShopDigital::DELIVERY) {
                ShopFulfillment::complete($order);
            }

            return $item;
        });
    }

    public static function handlesItem(ShopAfterSale $sale): bool
    {
        return $sale->order_item_id !== null && AppModules::hasForum();
    }

    public static function settleItemSale(ShopAfterSale $sale): void
    {
        DB::transaction(function () use ($sale): void {
            Order::query()->whereKey($sale->order_id)->lockForUpdate()->value('id');
            $locked = ShopAfterSale::query()->lockForUpdate()->find($sale->id);
            if (! $locked || in_array($locked->status, ['rejected', 'cancelled'], true)) {
                return;
            }
            $item = self::refundItem((int) $locked->order_id, (int) $locked->order_item_id);
            $locked->forceFill([
                'status' => 'completed',
                'amount' => $item ? (float) $item->refund_amount : $locked->amount,
            ])->save();
        });
    }
}
