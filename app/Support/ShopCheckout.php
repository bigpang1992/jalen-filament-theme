<?php

namespace App\Support;

use App\Enums\CountryCode;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\OrderItem;
use App\Models\Shop\Payment;
use App\Models\Shop\Product;
use App\Models\Shop\ProductSku;
use App\Models\Shop\ShopAfterSale;
use App\Models\Shop\ShopCoupon;
use App\Models\Shop\ShopCouponUsage;
use App\Models\Shop\ShopGroup;
use App\Models\Shop\ShopGroupMember;
use App\Models\Shop\ShopOrderTrace;
use App\Models\Shop\ShopPickupStore;
use App\Models\Shop\ShopPointLog;
use App\Models\Shop\ShopSeckill;
use App\Models\Shop\ShopWalletLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ShopCheckout
{
    /**
     * @return array{subtotal: float, shipping: float, coupon: float, points: float, tax: float, tax_rate: float, payable: float, coupon_code: string, points_used: int}
     */
    public static function quote(?string $couponCode = null, int $points = 0, ?string $deliveryType = null): array
    {
        $subtotal = ShopCart::subtotal(true);
        $deliveryType = $deliveryType ?: (string) session('shop_delivery', 'express');
        $shipping = $deliveryType === 'pickup' ? 0.0 : ShopCart::shipping($subtotal, true);
        $couponCode = strtoupper(trim((string) $couponCode));
        $couponOff = 0.0;
        $member = ShopMember::user();

        if ($couponCode !== '') {
            $coupon = ShopCouponBook::findOpen($couponCode)
                ?? ShopCoupon::query()->where('code', $couponCode)->first();
            if ($coupon && ShopCouponBook::canUse($member, $coupon)) {
                $couponOff = ShopCouponBook::discount($coupon, $subtotal);
            }
        }

        $afterCoupon = max(0, $subtotal - $couponOff);
        $pointsUsed = 0;
        $pointsOff = 0.0;
        if ($member && $points > 0) {
            $pointsUsed = min($points, ShopPoints::maxUsable($member, $afterCoupon));
            $pointsOff = min($afterCoupon, ShopPoints::discountFor($pointsUsed));
        }

        $net = max(0, $afterCoupon - $pointsOff);
        $taxRate = ShopMoney::taxRate();
        $tax = round(($net + $shipping) * $taxRate / 100, 2);
        $payable = round($net + $tax + $shipping, 2);

        return [
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'coupon' => $couponOff,
            'points' => $pointsOff,
            'tax' => $tax,
            'tax_rate' => $taxRate,
            'payable' => $payable,
            'coupon_code' => $couponOff > 0 ? $couponCode : '',
            'points_used' => $pointsUsed,
        ];
    }

    public static function issueIdempotencyKey(): string
    {
        return Str::random(32);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function place(array $data): Order
    {
        $idempotencyKey = trim((string) ($data['idempotency_key'] ?? ''));
        if ($idempotencyKey !== '') {
            $cacheKey = 'shop:checkout:idem:'.hash('sha256', $idempotencyKey);
            $existingNumber = Cache::get($cacheKey);
            if (is_string($existingNumber) && $existingNumber !== '') {
                $existing = Order::query()
                    ->with(['orderItems.product', 'customer', 'address', 'traces'])
                    ->where('number', $existingNumber)
                    ->first();
                if ($existing) {
                    return $existing;
                }
            }
        }

        [$lines, $member, $method] = self::validateCartAndResolveMethod($data);

        $order = DB::transaction(function () use ($data, $lines, $member, $method) {
            if ($member) {
                $member = Customer::query()->lockForUpdate()->find($member->id);
            }

            [$data, $deliveryType, $store, $quote, $customer] = self::resolveDeliveryAndCustomer($data, $member);

            return self::persistOrderLinesAndEffects($data, $lines, $member, $customer, $method, $deliveryType, $store, $quote);
        });

        if ($idempotencyKey !== '') {
            Cache::put('shop:checkout:idem:'.hash('sha256', $idempotencyKey), $order->number, now()->addMinutes(10));
        }

        return $order;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: \Illuminate\Support\Collection, 1: ?Customer, 2: PaymentMethod}
     */
    private static function validateCartAndResolveMethod(array $data): array
    {
        $lines = ShopCart::lines(true);
        if ($lines->isEmpty()) {
            throw ValidationException::withMessages(['cart' => __('front.shop.cart_none_selected')]);
        }

        $groupIds = $lines->pluck('group_id')->filter()->unique();
        $seckillIds = $lines->pluck('seckill')->filter()->pluck('id')->unique();
        if ($groupIds->count() > 1 || ($groupIds->isNotEmpty() && $lines->count() !== 1)) {
            throw ValidationException::withMessages(['cart' => __('front.shop.group_cart_only')]);
        }
        if ($seckillIds->isNotEmpty() && $lines->count() !== 1) {
            throw ValidationException::withMessages(['cart' => __('front.shop.seckill_cart_only')]);
        }

        $member = ShopMember::user();
        $requested = (string) ($data['payment_method'] ?? '');
        $method = match ($requested) {
            'demo_online' => PaymentMethod::DemoOnline,
            'wallet' => PaymentMethod::Wallet,
            default => PaymentMethod::CashOnDelivery,
        };
        if ($method === PaymentMethod::Wallet && ! $member) {
            throw ValidationException::withMessages(['payment_method' => __('front.shop.wallet_login')]);
        }

        return [$lines, $member, $method];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: array<string, mixed>, 1: string, 2: ?ShopPickupStore, 3: array<string, mixed>, 4: Customer}
     */
    private static function resolveDeliveryAndCustomer(array $data, ?Customer $member): array
    {
        $deliveryType = (($data['delivery_type'] ?? session('shop_delivery', 'express')) === 'pickup') ? 'pickup' : 'express';
        $store = null;
        if ($deliveryType === 'pickup') {
            $store = ShopPickupStore::query()->where('is_active', true)->find((int) ($data['pickup_store_id'] ?? 0));
            if (! $store) {
                throw ValidationException::withMessages(['pickup_store_id' => __('front.shop.pickup_need_store')]);
            }
            $data['city'] = $store->city;
            $data['street'] = $store->name.' '.$store->address;
        }

        $quote = self::quote($data['coupon_code'] ?? session('shop_coupon'), (int) ($data['points'] ?? session('shop_points', 0)), $deliveryType);
        $customer = $member;
        if (! $customer) {
            $existing = Customer::query()->where('email', $data['email'])->lockForUpdate()->first();
            if ($existing && $existing->isMember()) {
                throw ValidationException::withMessages(['email' => __('front.shop.member_email')]);
            }
            $customer = $existing ?: Customer::query()->create([
                'email' => $data['email'],
                'name' => $data['name'],
                'phone' => $data['phone'],
            ]);
            $customer->fill(['name' => $data['name'], 'phone' => $data['phone']])->save();
        }

        return [$data, $deliveryType, $store, $quote, $customer];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  \Illuminate\Support\Collection  $lines
     * @param  array<string, mixed>  $quote
     */
    private static function persistOrderLinesAndEffects(
        array $data,
        $lines,
        ?Customer $member,
        Customer $customer,
        PaymentMethod $method,
        string $deliveryType,
        ?ShopPickupStore $store,
        array $quote,
    ): Order {
        $groupId = $lines->first()['group_id'] ?? null;
        $seckillId = $lines->first()['seckill']?->id;

        $order = Order::query()->create([
            'customer_id' => $customer->id,
            'number' => self::nextNumber(),
            'total_price' => $quote['payable'],
            'tax_amount' => $quote['tax'],
            'currency' => ShopMoney::code(),
            'shipping_price' => $quote['shipping'],
            'shipping_method' => $deliveryType === 'pickup' ? 'pickup' : 'standard',
            'delivery_type' => $deliveryType,
            'pickup_store_id' => $store?->id,
            'pickup_code' => $store ? (string) random_int(100000, 999999) : null,
            'status' => $groupId ? OrderStatus::Processing : OrderStatus::New,
            'notes' => $data['notes'] ?? null,
            'discount_amount' => $quote['coupon'],
            'coupon_code' => $quote['coupon_code'] ?: null,
            'points_used' => $quote['points_used'],
            'points_discount' => $quote['points'],
            'payment_method' => $method->value,
            'paid_at' => in_array($method, [PaymentMethod::DemoOnline, PaymentMethod::Wallet], true) ? now() : null,
            'invoice_type' => $data['invoice_type'] ?? 'none',
            'invoice_title' => $data['invoice_title'] ?? null,
            'invoice_tax_no' => $data['invoice_tax_no'] ?? null,
            'receiver_name' => $data['name'],
            'receiver_phone' => $data['phone'],
            'group_id' => $groupId,
            'seckill_id' => $seckillId,
        ]);

        foreach ($lines as $line) {
            OrderItem::query()->create([
                'order_id' => $order->id,
                'product_id' => $line['product']->id,
                'sku_id' => $line['sku']?->id,
                'sku_code' => $line['sku']?->sku ?: $line['product']->sku,
                'specs_label' => $line['specs_label'],
                'product_name' => ShopCatalog::productName($line['product']->slug, $line['product']->name),
                'qty' => $line['qty'],
                'unit_price' => $line['price'],
            ]);

            $name = ShopCatalog::productName($line['product']->slug, $line['product']->name);
            if ($line['seckill']) {
                $seckill = ShopSeckill::query()->lockForUpdate()->find($line['seckill']->id);
                self::takeStock($seckill, (int) $line['qty'], false, $name);
            } elseif ($line['sku']) {
                $sku = ProductSku::query()->lockForUpdate()->find($line['sku']->id);
                self::takeStock($sku, (int) $line['qty'], (bool) $line['product']->backorder, $name);
            } else {
                $product = Product::query()->lockForUpdate()->find($line['product']->id);
                self::takeStock($product, (int) $line['qty'], (bool) $line['product']->backorder, $name);
            }

            Product::query()->whereKey($line['product']->id)->increment('sales_count', (int) $line['qty']);
        }

        if ($method === PaymentMethod::Wallet && $member) {
            ShopWallet::add($member, -1 * (float) $quote['payable'], 'pay', $order->id);
        }

        $order->address()->create([
            'country' => CountryCode::Cn,
            'street' => $data['street'],
            'city' => $data['city'],
            'state' => $data['name'].' / '.$data['phone'],
            'zip' => '',
        ]);

        Payment::query()->create([
            'order_id' => $order->id,
            'reference' => match ($method) {
                PaymentMethod::DemoOnline => 'PAY-',
                PaymentMethod::Wallet => 'WAL-',
                default => 'COD-',
            }.$order->number,
            'provider' => 'demo',
            'method' => $method,
            'amount' => $order->total_price,
            'currency' => ShopMoney::enum(),
        ]);

        if ($quote['coupon_code'] !== '') {
            $coupon = ShopCoupon::query()->where('code', $quote['coupon_code'])->lockForUpdate()->first();
            if ($coupon && ShopCouponBook::canUse($member, $coupon)) {
                $order->forceFill(['coupon_id' => $coupon->id])->save();
                $usage = $member
                    ? ShopCouponUsage::query()
                        ->where('coupon_id', $coupon->id)
                        ->where('customer_id', $customer->id)
                        ->whereNull('used_at')
                        ->lockForUpdate()
                        ->first()
                    : null;
                if ($usage) {
                    $usage->forceFill([
                        'order_id' => $order->id,
                        'used_at' => now(),
                    ])->save();
                } else {
                    ShopCouponUsage::query()->create([
                        'coupon_id' => $coupon->id,
                        'customer_id' => $customer->id,
                        'order_id' => $order->id,
                        'used_at' => now(),
                    ]);
                    $coupon->increment('claimed');
                }
            }
        }

        if ($member && $quote['points_used'] > 0) {
            ShopPoints::add($member, -$quote['points_used'], 'redeem', $order->id);
        }

        if ($groupId) {
            self::joinGroup((int) $groupId, $customer, $order);
        }

        ShopOrderTrace::query()->create([
            'order_id' => $order->id,
            'status' => 'created',
            'content' => '订单已提交',
            'happened_at' => now(),
        ]);

        $fresh = $order->fresh(['orderItems.product', 'customer', 'address', 'traces']);
        DB::afterCommit(function () use ($fresh): void {
            if ($fresh) {
                ShopNotifier::placed($fresh);
            }
        });

        return $fresh;
    }

    public static function markPaidDemo(Order $order): void
    {
        if ($order->paid_at || $order->status === OrderStatus::Cancelled) {
            return;
        }

        $order->forceFill([
            'payment_method' => PaymentMethod::DemoOnline->value,
            'paid_at' => now(),
        ])->save();

        $order->payments()->update([
            'method' => PaymentMethod::DemoOnline,
            'reference' => 'PAY-'.$order->number,
        ]);
    }

    public static function cancel(Order $order, string $trace = '订单已取消'): void
    {
        DB::transaction(function () use ($order, $trace): void {
            $order = Order::query()->with(['orderItems', 'customer'])->lockForUpdate()->find($order->id);
            if (! $order || $order->status === OrderStatus::Cancelled) {
                return;
            }

            foreach ($order->orderItems as $item) {
                if ($order->seckill_id) {
                    ShopSeckill::query()->whereKey($order->seckill_id)->increment('qty', (int) $item->qty);
                } elseif ($item->sku_id) {
                    ProductSku::query()->whereKey($item->sku_id)->increment('qty', (int) $item->qty);
                } elseif ($item->product_id) {
                    Product::query()->whereKey($item->product_id)->increment('qty', (int) $item->qty);
                }
                if ($item->product_id) {
                    Product::query()->whereKey($item->product_id)->where('sales_count', '>=', (int) $item->qty)->decrement('sales_count', (int) $item->qty);
                }
            }

            if ($order->paid_at && $order->customer && $order->customer->isMember()) {
                $paidByWallet = $order->payment_method === PaymentMethod::Wallet->value;
                $paidByDemo = $order->payment_method === PaymentMethod::DemoOnline->value;
                $alreadyRefunded = ShopWalletLog::query()
                    ->where('order_id', $order->id)
                    ->where('reason', 'refund')
                    ->exists();
                if (($paidByWallet || $paidByDemo) && ! $alreadyRefunded) {
                    ShopWallet::add($order->customer, (float) $order->total_price, 'refund', $order->id);
                }
            }

            if ((int) $order->points_used > 0 && $order->customer) {
                ShopPoints::add($order->customer, (int) $order->points_used, 'refund', $order->id);
            }

            $awarded = ShopPointLog::query()
                ->where('order_id', $order->id)
                ->whereIn('reason', ['order', 'invite'])
                ->get();
            foreach ($awarded as $log) {
                $owner = Customer::query()->find($log->customer_id);
                if ($owner) {
                    ShopPoints::add($owner, -1 * (int) $log->delta, 'clawback', $order->id, false);
                }
            }

            $usage = ShopCouponUsage::query()->where('order_id', $order->id)->first();
            if ($usage) {
                $owner = $usage->customer_id ? Customer::query()->find($usage->customer_id) : null;
                if ($owner && $owner->isMember()) {
                    $usage->forceFill(['order_id' => null, 'used_at' => null])->save();
                } else {
                    $coupon = ShopCoupon::query()->find($usage->coupon_id);
                    $usage->delete();
                    if ($coupon && (int) $coupon->claimed > 0) {
                        $coupon->decrement('claimed');
                    }
                }
            }

            ShopGroupMember::query()->where('order_id', $order->id)->delete();

            $order->update(['status' => OrderStatus::Cancelled]);
            self::addTrace($order, 'cancelled', $trace);
        });
    }

    public static function settleAfterSale(ShopAfterSale $sale): void
    {
        $sale->loadMissing('order');
        if (! $sale->order || $sale->status === 'rejected') {
            return;
        }

        if ($sale->order->status !== OrderStatus::Cancelled) {
            self::cancel($sale->order, '售后已完成');
        }
        if ($sale->status !== 'completed') {
            $sale->forceFill(['status' => 'completed'])->save();
        }
    }

    public static function addTrace(Order $order, string $status, string $content): void
    {
        ShopOrderTrace::query()->create([
            'order_id' => $order->id,
            'status' => $status,
            'content' => $content,
            'happened_at' => now(),
        ]);
    }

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

            $already = ShopPointLog::query()
                ->where('order_id', $locked->id)
                ->where('reason', 'order')
                ->exists();
            if ($already) {
                return;
            }

            $earn = (int) floor((float) $locked->total_price);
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
                    $bonus = (int) floor((float) $locked->total_price * 0.05);
                    if ($bonus > 0) {
                        ShopPoints::add($parent, $bonus, 'invite', $locked->id);
                    }
                }
            }
        });
    }

    private static function takeStock(?Model $model, int $qty, bool $backorder, string $name): void
    {
        if (! $model) {
            throw ValidationException::withMessages([
                'cart' => __('front.shop.stock_short', ['name' => $name]),
            ]);
        }

        if ($backorder) {
            $model->decrement('qty', $qty);

            return;
        }

        $affected = $model->newQuery()
            ->whereKey($model->getKey())
            ->where('qty', '>=', $qty)
            ->decrement('qty', $qty);

        if ($affected < 1) {
            throw ValidationException::withMessages([
                'cart' => __('front.shop.stock_short', ['name' => $name]),
            ]);
        }
    }

    private static function joinGroup(int $groupId, Customer $customer, Order $order): void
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
            Order::query()->whereIn('id', $orderIds)->update(['status' => OrderStatus::New]);
        }
    }

    private static function nextNumber(): string
    {
        do {
            $number = 'JQ'.now()->format('ymdHis').Str::upper(Str::random(3));
        } while (Order::query()->where('number', $number)->exists());

        return $number;
    }
}
