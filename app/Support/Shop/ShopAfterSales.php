<?php

declare(strict_types=1);

namespace App\Support\Shop;

use App\Enums\OrderStatus;
use App\Enums\Shop\AfterSaleType;
use App\Models\Shop\Order;
use App\Models\Shop\OrderItem;
use App\Models\Shop\ShopAfterSale;
use App\Support\Shared\BusinessEventLogger;
use App\Support\ShopCheckout;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ShopAfterSales
{
    public const OPEN = ['pending', 'approved', 'returning'];

    public static function canApply(Order $order): bool
    {
        if (in_array($order->status, [OrderStatus::Shipped, OrderStatus::Delivered], true)) {
            return true;
        }

        return $order->status !== OrderStatus::Cancelled && $order->paid_at !== null && $order->fulfilled_at !== null;
    }

    public static function isShipped(Order $order): bool
    {
        return in_array($order->status, [OrderStatus::Shipped, OrderStatus::Delivered], true);
    }

    public static function canApplyWhole(Order $order): bool
    {
        if (! self::isShipped($order)) {
            return false;
        }
        $order->loadMissing('orderItems');

        return ShopDigitalAfterSale::isRefundable($order, $order->orderItems);
    }

    /** @param  array{type: string, reason: string, detail?: ?string, order_item_id?: int|string|null}  $data */
    public static function apply(Order $order, array $data): ShopAfterSale
    {
        $type = AfterSaleType::from($data['type']);
        $itemId = filled($data['order_item_id'] ?? null) ? (int) $data['order_item_id'] : null;

        return DB::transaction(function () use ($order, $data, $type, $itemId): ShopAfterSale {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $locked->load('orderItems');
            if (! self::canApply($locked)) {
                self::reject('error_after_sale_closed');
            }

            $item = $itemId === null ? null : self::findItem($locked, $itemId);
            if ($item && ! $locked->paid_at) {
                self::reject('error_unpaid');
            }
            if (! self::isShipped($locked) && (! $item || $type !== AfterSaleType::Refund)) {
                self::reject('error_after_sale_closed');
            }

            self::assertNoConflict($locked, $item);
            ShopDigitalAfterSale::assertRefundable($locked, $item ? [$item] : $locked->orderItems, $type);

            $amount = $item
                ? ShopOrderAllocation::for($locked)->refundableOf($item)
                : max(0.0, round((float) $locked->total_price - ShopOrderAllocation::refundedTotal($locked), 2));

            $sale = ShopAfterSale::query()->create([
                'number' => 'AS'.now()->format('ymdHis').Str::upper(Str::random(4)),
                'order_id' => $locked->id,
                'order_item_id' => $item?->id,
                'customer_id' => $locked->customer_id,
                'type' => $type->value,
                'status' => 'pending',
                'reason' => $data['reason'],
                'detail' => $data['detail'] ?? null,
                'amount' => $amount,
            ]);
            BusinessEventLogger::record('shop', 'after_sale.applied', [
                'order_id' => (int) $locked->id,
                'after_sale_id' => (int) $sale->id,
                'type' => $type->value,
                'amount' => round((float) $amount, 2),
            ]);

            return $sale;
        });
    }

    public static function cancelByBuyer(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            if (! in_array($locked->status, [OrderStatus::New, OrderStatus::Processing], true)) {
                self::reject('error_not_cancellable');
            }
            $locked->load('orderItems');
            ShopDigitalAfterSale::assertRefundable($locked, $locked->orderItems, AfterSaleType::Refund, true);
            ShopCheckout::cancel($locked);
        });
    }

    public static function findItem(Order $order, int $itemId): OrderItem
    {
        $order->loadMissing('orderItems');
        $item = $order->orderItems->firstWhere('id', $itemId);
        if (! $item || $item->isRefunded()) {
            self::reject('error_item');
        }

        return $item;
    }

    public static function hasOpenFor(Order $order, ?int $itemId): bool
    {
        $open = ShopAfterSale::query()->where('order_id', $order->id)->whereIn('status', self::OPEN);
        if ($itemId !== null) {
            $open->where(fn ($query) => $query->whereNull('order_item_id')->orWhere('order_item_id', $itemId));
        }

        return $open->exists();
    }

    private static function assertNoConflict(Order $order, ?OrderItem $item): void
    {
        if (self::hasOpenFor($order, $item ? (int) $item->id : null)) {
            self::reject('error_after_sale_open');
        }
    }

    private static function reject(string $key): never
    {
        throw ValidationException::withMessages(['after_sale' => __('forum_commerce.'.$key)]);
    }
}
