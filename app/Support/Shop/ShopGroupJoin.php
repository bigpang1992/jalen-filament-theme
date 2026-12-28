<?php

declare(strict_types=1);

namespace App\Support\Shop;

use App\Enums\OrderStatus;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\ShopGroup;
use App\Models\Shop\ShopGroupMember;
use Illuminate\Validation\ValidationException;

final class ShopGroupJoin
{
    public static function join(int $groupId, Customer $customer, Order $order): void
    {
        $group = ShopGroup::query()->lockForUpdate()->find($groupId);
        if (! $group || ! $group->isOpen()) {
            throw ValidationException::withMessages(['cart' => __('front.shop.group_closed')]);
        }

        $already = ShopGroupMember::query()
            ->where('group_id', $group->id)
            ->where('customer_id', $customer->id)
            ->exists();
        if ($already) {
            throw ValidationException::withMessages(['cart' => __('front.shop.group_joined')]);
        }

        if ($group->members()->count() >= (int) $group->need_size) {
            throw ValidationException::withMessages(['cart' => __('front.shop.group_closed')]);
        }

        ShopGroupMember::query()->create([
            'group_id' => $group->id,
            'customer_id' => $customer->id,
            'order_id' => $order->id,
        ]);

        if ($group->members()->count() >= (int) $group->need_size) {
            $group->forceFill(['status' => 'success'])->save();
            $orderIds = $group->members()->pluck('order_id')->filter();
            Order::query()
                ->whereIn('id', $orderIds)
                ->where('status', OrderStatus::Processing->value)
                ->update(['status' => OrderStatus::New]);
        }
    }

    public static function blocksShipping(Order $order): bool
    {
        return $order->group_id !== null && $order->group?->status !== 'success';
    }
}
