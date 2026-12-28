<?php

declare(strict_types=1);

namespace App\Support\Shop;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Shop\Order;
use App\Support\AppModules;
use App\Support\Forum\ForumSettings;
use App\Support\ShopCheckout;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

final class ShopOrderTimeout
{
    public static function cancelExpired(): int
    {
        $minutes = ForumSettings::int('order_timeout_minutes');
        if (! AppModules::hasForum() || $minutes <= 0) {
            return 0;
        }

        $deadline = now()->subMinutes($minutes);
        $count = 0;
        self::expired($deadline)->select('id')->chunkById(100, function (Collection $orders) use ($deadline, &$count): void {
            foreach ($orders as $order) {
                try {
                    $count += self::cancelOne((int) $order->id, $deadline) ? 1 : 0;
                } catch (Throwable $e) {
                    Log::error('shop.order.timeout_failed', ['order_id' => $order->id, 'error' => $e->getMessage()]);
                }
            }
        });

        return $count;
    }

    private static function cancelOne(int $id, Carbon $deadline): bool
    {
        return DB::transaction(function () use ($id, $deadline): bool {
            $order = self::expired($deadline)->whereKey($id)->lockForUpdate()->first();
            if (! $order) {
                return false;
            }
            ShopCheckout::cancel($order, '超时未支付，订单已自动取消');

            return true;
        });
    }

    /** @return Builder<Order> */
    private static function expired(Carbon $deadline): Builder
    {
        return Order::query()
            ->whereIn('status', [OrderStatus::New->value, OrderStatus::Processing->value])
            ->whereNull('paid_at')
            ->where('created_at', '<', $deadline)
            ->whereNotNull('payment_method')
            ->where('payment_method', '!=', PaymentMethod::CashOnDelivery->value);
    }
}
