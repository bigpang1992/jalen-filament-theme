<?php

declare(strict_types=1);

namespace App\Support\Shop;

use App\Enums\OrderStatus;
use App\Models\Comment;
use App\Models\Shop\Order;
use App\Models\Shop\Product;
use App\Models\Shop\ShopAfterSale;
use App\Support\ShopCheckout;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * 纯电商模式下的订单状态变更与售后/评价写入服务（收口控制器直写）。
 */
final class ShopOrderDirectActions
{
    public static function confirmOrder(Order $order): void
    {
        $confirmed = DB::transaction(function () use ($order): Order {
            $locked = Order::query()->lockForUpdate()->find($order->id);
            if (! $locked || $locked->status !== OrderStatus::Shipped) {
                throw ValidationException::withMessages(['order' => __('front.shop.order_cannot_confirm')]);
            }

            $locked->forceFill([
                'status' => OrderStatus::Delivered,
                'delivered_at' => $locked->delivered_at ?? now(),
            ])->save();
            ShopCheckout::addTrace($locked, 'delivered', '已确认收货');

            return $locked;
        });

        $order->setRawAttributes($confirmed->getAttributes(), true);
        ShopCheckout::rewardOnDelivered($confirmed);
    }

    /** @param  array<string, mixed>  $data */
    public static function createAfterSale(Order $order, array $data): ShopAfterSale
    {
        return ShopAfterSale::query()->create([
            'number' => 'AS'.now()->format('ymdHis').Str::upper(Str::random(3)),
            'order_id' => $order->id,
            'customer_id' => $order->customer_id,
            'type' => $data['type'],
            'status' => 'pending',
            'reason' => $data['reason'],
            'detail' => $data['detail'] ?? null,
            'amount' => $order->total_price,
        ]);
    }

    /** @param  array<string, mixed>  $data */
    public static function submitReturn(ShopAfterSale $sale, array $data): void
    {
        $sale->forceFill([
            'return_express_company' => $data['return_express_company'],
            'return_express_no' => $data['return_express_no'],
            'returned_at' => now(),
            'status' => 'returning',
        ])->save();
    }

    public static function cancelAfterSale(ShopAfterSale $sale): void
    {
        $sale->forceFill(['status' => 'cancelled'])->save();
    }

    /** @param  array<string, mixed>  $data */
    public static function createReview(Order $order, array $data): Comment
    {
        return Comment::query()->create([
            'customer_id' => $order->customer_id,
            'commentable_type' => Product::class,
            'commentable_id' => $data['product_id'],
            'order_id' => $order->id,
            'rating' => $data['rating'],
            'title' => '评价',
            'content' => $data['content'],
            'is_visible' => true,
        ]);
    }
}
