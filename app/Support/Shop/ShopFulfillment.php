<?php

declare(strict_types=1);

namespace App\Support\Shop;

use App\Enums\OrderStatus;
use App\Enums\ProductKind;
use App\Enums\Shop\DeliveryStatus;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\OrderItem;
use App\Models\Shop\Product;
use App\Models\Shop\ShopDigitalDelivery;
use App\Support\AppModules;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumNotifier;
use App\Support\Forum\ForumPaidThreads;
use App\Support\Shop\Fulfillment\FulfillmentRegistry;
use App\Support\Shop\Fulfillment\VirtualCodeStock;
use App\Support\ShopCheckout;
use Illuminate\Database\ConcurrencyErrorDetector;
use Illuminate\Database\DeadlockException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

/** 数字商品履约：以 orders.fulfilled_at 与 order_item_id 唯一约束保证幂等。 */
final class ShopFulfillment
{
    public static function reserve(Order $order): void
    {
        $order->load(['orderItems.product.membershipPlan']);
        foreach ($order->orderItems as $item) {
            $strategy = FulfillmentRegistry::find($item->kind());
            if ($strategy && $item->product) {
                $strategy->reserve($order, $item, $item->product);
            }
        }
    }

    public static function fulfill(Order $order): void
    {
        if (! AppModules::hasForum() || $order->fulfilled_at) {
            return;
        }

        DB::transaction(function () use ($order): void {
            $locked = self::lockOrder((int) $order->id);
            if (! $locked || $locked->fulfilled_at) {
                return;
            }
            $items = self::digitalItems($locked);
            if ($items->isEmpty()) {
                return;
            }

            self::lockPaidThreads($locked);
            $existing = ShopDigitalDelivery::query()->where('order_id', $locked->id)->pluck('order_item_id')->flip();
            $allocation = ShopOrderAllocation::for($locked);
            $failed = false;
            foreach ($items as $item) {
                if (! $existing->has($item->id) && ! self::attempt($locked, $item, $allocation, null)) {
                    $failed = true;
                }
            }

            $locked->forceFill(['fulfilled_at' => now()])->save();
            if ($failed) {
                ForumNotifier::send((int) $locked->customer_id, ForumNotifier::DELIVERY_FAILED, null, null);
                ShopCheckout::addTrace($locked, 'delivery_failed', '部分数字商品交付失败');
            }
            self::complete($locked);
        });
    }

    public static function retry(ShopDigitalDelivery $delivery): bool
    {
        if (! AppModules::hasForum()) {
            return false;
        }

        return DB::transaction(function () use ($delivery): bool {
            $order = self::lockOrder((int) $delivery->order_id);
            $current = ShopDigitalDelivery::query()->lockForUpdate()->find($delivery->id);
            if (! $order || ! $current || ! $current->isFailed() || $current->revoked_at) {
                return false;
            }
            $item = $order->orderItems->firstWhere('id', $current->order_item_id);
            if (! $item || $item->isRefunded() || ShopAfterSales::hasOpenFor($order, (int) $item->id)) {
                return false;
            }

            self::lockPaidThreads($order);
            $ok = self::attempt($order, $item, ShopOrderAllocation::for($order), $current);
            if ($ok) {
                self::complete($order);
            }

            return $ok;
        });
    }

    public static function retryFailed(): int
    {
        $limit = max(1, (int) config('shop-payments.delivery.max_attempts', 5));
        $done = 0;
        ShopDigitalDelivery::query()
            ->failed()
            ->where('attempts', '<', $limit)
            ->select(['id', 'order_id'])
            ->chunkById(100, function (Collection $rows) use (&$done): void {
                foreach ($rows as $row) {
                    try {
                        $done += self::retry($row) ? 1 : 0;
                    } catch (Throwable $e) {
                        Log::error('shop.delivery.retry_failed', ['delivery_id' => $row->id, 'error' => $e->getMessage()]);
                    }
                }
            });

        return $done;
    }

    public static function reveal(int $deliveryId, int $customerId): ShopDigitalDelivery
    {
        $orderId = ShopDigitalDelivery::query()->whereKey($deliveryId)->where('customer_id', $customerId)->value('order_id')
            ?? abort(404);

        return DB::transaction(function () use ($deliveryId, $orderId): ShopDigitalDelivery {
            $order = Order::query()->lockForUpdate()->find($orderId);
            $delivery = ShopDigitalDelivery::query()->lockForUpdate()->findOrFail($deliveryId);
            if (! $order || $order->status === OrderStatus::Cancelled || $delivery->revoked_at || $delivery->isFailed()) {
                ForumAccess::fail('forum_commerce.error_delivery_unavailable');
            }
            if ($delivery->viewed_at === null) {
                if (ShopAfterSales::hasOpenFor($order, (int) $delivery->order_item_id)) {
                    ForumAccess::fail('forum_commerce.error_after_sale_open');
                }
                $delivery->forceFill(['viewed_at' => now()])->save();
                VirtualCodeStock::markViewed((int) $delivery->order_item_id);
            }

            return $delivery;
        });
    }

    public static function revoke(Order $order): void
    {
        $order->loadMissing('orderItems');
        $items = $order->orderItems->filter(fn (OrderItem $item): bool => $item->kind()->isDigital() || $order->fulfilled_at);
        self::revokeItems($items->values()->all());
    }

    /** @param  list<OrderItem>  $items */
    public static function revokeItems(array $items): void
    {
        $ids = array_map(fn (OrderItem $item): int => (int) $item->id, $items);
        if ($ids === []) {
            return;
        }
        ShopDigitalDelivery::query()->whereIn('order_item_id', $ids)->whereNull('revoked_at')->update(['revoked_at' => now()]);
        foreach (FulfillmentRegistry::all() as $strategy) {
            $strategy->revoke($ids);
        }
    }

    public static function lockPaidThreads(Order $order): void
    {
        $order->loadMissing('orderItems');
        ForumPaidThreads::lockForProducts($order->orderItems
            ->filter(fn (OrderItem $item): bool => $item->kind() === ProductKind::PaidThread)
            ->map(fn (OrderItem $item): int => (int) $item->product_id)
            ->values()
            ->all());
    }

    private static function lockOrder(int $id): ?Order
    {
        $order = Order::query()->lockForUpdate()->find($id);
        if (! $order || ! $order->paid_at || $order->status === OrderStatus::Cancelled) {
            return null;
        }
        $order->load(['orderItems.product.membershipPlan', 'customer']);
        $order->orderItems->each(fn (OrderItem $item) => $item->setRelation('order', $order));

        return $order->customer?->isMember() ? $order : null;
    }

    /** @return Collection<int, OrderItem> */
    private static function digitalItems(Order $order): Collection
    {
        return $order->orderItems->filter(fn (OrderItem $item): bool => $item->kind()->isDigital() && ! $item->isRefunded())->values();
    }

    private static function attempt(Order $order, OrderItem $item, ShopOrderAllocation $allocation, ?ShopDigitalDelivery $delivery): bool
    {
        /** @var Customer $customer */
        $customer = $order->customer;
        $product = $item->product;
        $kind = $item->kind();
        $isCode = $kind === ProductKind::Virtual && $product instanceof Product && VirtualCodeStock::isCodeItem($product, $item);

        $delivery ??= new ShopDigitalDelivery([
            'order_id' => $order->id,
            'order_item_id' => $item->id,
            'customer_id' => $customer->id,
            'product_id' => $product?->id,
            'kind' => $kind->value,
            'title' => mb_substr((string) ($item->product_name ?: $product?->name), 0, 255),
            'attempts' => 0,
        ]);
        $delivery->attempts = (int) $delivery->attempts + 1;
        $delivery->is_code = $isCode;
        $missingTarget = ! FulfillmentRegistry::find($kind) || ! $product instanceof Product;

        try {
            $content = DB::transaction(function () use ($customer, $item, $product, $kind, $allocation, $missingTarget): string {
                $strategy = FulfillmentRegistry::find($kind);
                if ($missingTarget || ! $strategy || ! $product) {
                    ForumAccess::fail('forum_commerce.error_delivery_unavailable');
                }

                return $strategy->deliver($customer, $item, $product, $allocation->netOf($item));
            });
        } catch (Throwable $e) {
            if (DB::transactionLevel() === 0 || $e instanceof DeadlockException || (new ConcurrencyErrorDetector)->causedByConcurrencyError($e)) {
                throw $e;
            }
            $permanent = $missingTarget || $e instanceof ValidationException;
            $maxAttempts = max(1, (int) config('shop-payments.delivery.max_attempts', 5));
            $delivery->forceFill([
                'status' => DeliveryStatus::Failed,
                'content' => null,
                'error' => self::describe($e, $item),
                'attempts' => $permanent ? max((int) $delivery->attempts, $maxAttempts) : (int) $delivery->attempts,
            ])->save();

            return false;
        }

        $delivery->forceFill([
            'status' => DeliveryStatus::Delivered,
            'content' => $content,
            'error' => null,
            // 会员与付费帖交付即生效，视为已使用。
            'viewed_at' => $kind === ProductKind::Virtual ? null : now(),
        ])->save();

        return true;
    }

    private static function describe(Throwable $e, OrderItem $item): string
    {
        if ($e instanceof ValidationException) {
            return mb_substr((string) (collect($e->errors())->flatten()->first() ?? $e->getMessage()), 0, 255);
        }
        Log::error('shop.delivery.failed', ['order_id' => $item->order_id, 'order_item_id' => $item->id, 'error' => $e->getMessage()]);

        return mb_substr((string) __('forum_commerce.error_delivery_internal'), 0, 255);
    }

    public static function complete(Order $order): void
    {
        $items = self::digitalItems($order);
        if ($items->isEmpty()) {
            return;
        }
        $delivered = ShopDigitalDelivery::query()
            ->whereIn('order_item_id', $items->modelKeys())
            ->where('status', DeliveryStatus::Delivered->value)
            ->whereNull('revoked_at')
            ->count();
        if ($delivered < $items->count()) {
            return;
        }

        if ($order->delivery_type !== ShopDigital::DELIVERY) {
            ShopCheckout::addTrace($order, 'digital_delivered', '数字商品已交付，实物商品等待发货');

            return;
        }
        if ($order->status === OrderStatus::Delivered) {
            return;
        }
        $order->forceFill(['status' => OrderStatus::Delivered])->save();
        ShopCheckout::addTrace($order, 'delivered', '数字商品已自动交付');
        ShopCheckout::rewardOnDelivered($order);
    }
}
