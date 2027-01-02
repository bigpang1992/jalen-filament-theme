<?php

declare(strict_types=1);

namespace App\Support\Shop\Checkout;

use App\Enums\OrderStatus;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\ShopPointLog;
use App\Support\Distribution\DistributionHooks;
use App\Support\Shop\ShopForumCheckout;
use App\Support\Shop\ShopOrderRewards;
use App\Support\ShopPoints;
use Illuminate\Support\Facades\DB;

final class ShopOrderRewarder
{
    public static function rewardOnDelivered(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $locked = Order::query()->lockForUpdate()->find($order->id);
            if (! $locked || $locked->status !== OrderStatus::Delivered) {
                return;
            }

            $customer = $locked->customer;
            if (! $customer || ! $customer->isMember()) {
                return;
            }

            ShopForumCheckout::onDelivered($locked);
            DistributionHooks::afterOrderDelivered($locked);

            $already = ShopPointLog::query()
                ->where('order_id', $locked->id)
                ->where('reason', 'order')
                ->exists();
            if ($already) {
                return;
            }

            $base = ShopOrderRewards::rewardBase($locked);
            $rate = (float) ($customer->customerGroup->points_rate ?? 1.0);
            $pointsRate = ($rate >= 0 && $rate <= 20) ? $rate : 1.0;
            $earn = (int) floor($base * $pointsRate);
            if ($earn > 0) {
                ShopPoints::add($customer, $earn, 'order', $locked->id);
            } else {
                ShopPointLog::query()->create([
                    'customer_id' => $customer->id,
                    'delta' => 0,
                    'balance' => (int) $customer->points,
                    'reason' => 'order',
                    'order_id' => $locked->id,
                ]);
            }

            if ($customer->parent_id) {
                $parent = Customer::query()->find($customer->parent_id);
                if ($parent && $parent->isMember()) {
                    $bonus = (int) floor($base * 0.05);
                    if ($bonus > 0) {
                        ShopPoints::add($parent, $bonus, 'invite', $locked->id);
                    }
                }
            }
        });
    }
}
