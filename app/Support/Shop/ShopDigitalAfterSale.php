<?php

declare(strict_types=1);

namespace App\Support\Shop;

use App\Enums\Shop\AfterSaleType;
use App\Enums\Shop\DigitalAfterSalePolicy;
use App\Models\Shop\Order;
use App\Models\Shop\OrderItem;
use App\Models\Shop\ShopDigitalDelivery;
use App\Support\Forum\ForumSettings;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/** 数字商品售后规则。交付失败的行未产生内容，不受策略限制。 */
final class ShopDigitalAfterSale
{
    /** @param  iterable<OrderItem>  $items */
    public static function assertRefundable(Order $order, iterable $items, AfterSaleType $type, bool $directCancel = false): void
    {
        $ids = [];
        foreach ($items as $item) {
            if ($item->kind()->isDigital() && ! $item->isRefunded()) {
                $ids[] = (int) $item->id;
            }
        }
        if ($ids === [] || ! $order->paid_at) {
            return;
        }
        if ($type !== AfterSaleType::Refund) {
            self::reject('error_digital_return');
        }

        $deliveries = ShopDigitalDelivery::query()
            ->whereIn('order_item_id', $ids)
            ->whereNull('revoked_at')
            ->get(['id', 'order_item_id', 'status', 'viewed_at']);
        $delivered = $deliveries->reject(fn (ShopDigitalDelivery $delivery): bool => $delivery->isFailed());
        if ($delivered->isEmpty()) {
            return;
        }

        $policy = DigitalAfterSalePolicy::current();
        if ($policy === DigitalAfterSalePolicy::None) {
            self::reject('error_after_sale_none');
        }
        self::assertWithinWindow($order);
        if ($policy === DigitalAfterSalePolicy::Unviewed && $delivered->contains(fn (ShopDigitalDelivery $d): bool => $d->viewed_at !== null)) {
            self::reject('error_after_sale_viewed');
        }
        if ($directCancel && $policy === DigitalAfterSalePolicy::Review) {
            self::reject('error_cancel_needs_review');
        }
    }

    /** @param  iterable<OrderItem>  $items */
    public static function isRefundable(Order $order, iterable $items, bool $directCancel = false): bool
    {
        try {
            self::assertRefundable($order, $items, AfterSaleType::Refund, $directCancel);

            return true;
        } catch (ValidationException) {
            return false;
        }
    }

    private static function assertWithinWindow(Order $order): void
    {
        $days = ForumSettings::int('digital_after_sale_days');
        if ($days > 0 && Carbon::parse($order->paid_at)->addDays($days)->isPast()) {
            self::reject('error_after_sale_expired');
        }
    }

    private static function reject(string $key): never
    {
        throw ValidationException::withMessages(['after_sale' => __('forum_commerce.'.$key)]);
    }
}
