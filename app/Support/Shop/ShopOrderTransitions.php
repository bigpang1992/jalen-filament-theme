<?php

declare(strict_types=1);

namespace App\Support\Shop;

use App\Enums\OrderStatus;
use App\Models\Shop\Order;
use App\Models\Shop\ShopAfterSale;
use App\Support\ShopCheckout;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** 条件更新保证并发请求只有一个生效。 */
final class ShopOrderTransitions
{
    public static function confirm(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $changed = Order::query()
                ->whereKey($order->id)
                ->where('status', OrderStatus::Shipped->value)
                ->update(['status' => OrderStatus::Delivered->value]);
            self::assertChanged($changed);
            ShopCheckout::addTrace($order, 'delivered', '已确认收货');
            ShopCheckout::rewardOnDelivered($order);
        });
    }

    public static function cancelAfterSale(ShopAfterSale $sale): void
    {
        self::assertChanged(ShopAfterSale::query()
            ->whereKey($sale->id)
            ->where('order_id', $sale->order_id)
            ->where('status', 'pending')
            ->update(['status' => 'cancelled']));
    }

    /** @param  array{return_express_company: string, return_express_no: string}  $data */
    public static function submitReturn(ShopAfterSale $sale, array $data): void
    {
        DB::transaction(function () use ($sale, $data): void {
            $locked = ShopAfterSale::query()
                ->whereKey($sale->id)
                ->where('order_id', $sale->order_id)
                ->where('type', 'return')
                ->whereIn('status', ['approved', 'returning'])
                ->lockForUpdate()
                ->first();
            self::assertChanged($locked ? 1 : 0);
            $locked->forceFill([
                'return_express_company' => $data['return_express_company'],
                'return_express_no' => $data['return_express_no'],
                'returned_at' => now(),
                'status' => 'returning',
            ])->save();
        });
    }

    private static function assertChanged(int $changed): void
    {
        if ($changed < 1) {
            throw ValidationException::withMessages(['order' => __('forum_commerce.error_state_changed')]);
        }
    }
}
