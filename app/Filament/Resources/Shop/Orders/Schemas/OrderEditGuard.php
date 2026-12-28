<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Orders\Schemas;

use App\Enums\OrderStatus;
use App\Models\Shop\Order;
use App\Support\AppModules;
use App\Support\Shop\ShopGroupJoin;
use App\Support\ShopCheckout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** 论坛商城后台订单编辑的状态约束。 */
final class OrderEditGuard
{
    private const LOCKED_FIELDS = ['customer_id', 'payment_method', 'items'];

    public static function isActive(): bool
    {
        return AppModules::hasForum();
    }

    public static function isLocked(?Model $record): bool
    {
        return self::isActive()
            && $record instanceof Order
            && ($record->paid_at !== null || $record->status === OrderStatus::Cancelled);
    }

    /** @return list<OrderStatus> */
    public static function allowedStatuses(?Model $record): array
    {
        if (! $record instanceof Order || ! $record->exists) {
            return [OrderStatus::New, OrderStatus::Processing];
        }
        $current = $record->status ?? OrderStatus::New;
        $next = match ($current) {
            OrderStatus::New => OrderStatus::Processing,
            OrderStatus::Processing => ShopGroupJoin::blocksShipping($record) ? null : OrderStatus::Shipped,
            OrderStatus::Shipped => OrderStatus::Delivered,
            OrderStatus::Delivered, OrderStatus::Cancelled => null,
        };

        return $next ? [$current, $next] : [$current];
    }

    /** @return array<string, string> */
    public static function statusOptions(?Model $record): array
    {
        $options = [];
        foreach (self::allowedStatuses($record) as $status) {
            $options[$status->value] = (string) $status->getLabel();
        }

        return $options;
    }

    /** @param  array<string, mixed>  $data */
    public static function save(Order $order, array $data): Order
    {
        return DB::transaction(function () use ($order, $data): Order {
            $locked = Order::withTrashed()->lockForUpdate()->findOrFail($order->id);
            if (self::isLocked($locked)) {
                $data = array_diff_key($data, array_flip(self::LOCKED_FIELDS));
            }

            $status = $data['status'] ?? $locked->status;
            $status = $status instanceof OrderStatus ? $status : OrderStatus::tryFrom((string) $status);
            if (! $status || ! in_array($status, self::allowedStatuses($locked), true)) {
                throw ValidationException::withMessages(['data.status' => __('forum_commerce.error_status_change')]);
            }

            $previous = $locked->status;
            $order->setRawAttributes($locked->getAttributes(), true);
            $order->update($data);
            if ($status !== $previous && $status === OrderStatus::Delivered) {
                ShopCheckout::rewardOnDelivered($order);
            }

            return $order;
        });
    }
}
