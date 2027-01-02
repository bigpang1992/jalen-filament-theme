<?php

declare(strict_types=1);

namespace App\Support\Shop\Checkout;

use App\Enums\CountryCode;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\OrderItem;
use App\Models\Shop\Payment;
use App\Models\Shop\Product;
use App\Models\Shop\ProductSku;
use App\Models\Shop\ShopOrderTrace;
use App\Models\Shop\ShopPickupStore;
use App\Models\Shop\ShopSeckill;
use App\Support\Distribution\DistributionAttribution;
use App\Support\Distribution\DistributionHooks;
use App\Support\Distribution\UsRegionNormalizer;
use App\Support\Shared\BusinessEventLogger;
use App\Support\Shop\Payment\ShopPayments;
use App\Support\Shop\ShopDigital;
use App\Support\Shop\ShopForumCheckout;
use App\Support\Shop\ShopGroupJoin;
use App\Support\ShopCart;
use App\Support\ShopCatalog;
use App\Support\ShopCheckoutIdempotency;
use App\Support\ShopCouponBook;
use App\Support\ShopMember;
use App\Support\ShopMoney;
use App\Support\ShopNotifier;
use App\Support\ShopPoints;
use App\Support\ShopWallet;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ShopOrderCreator
{
    /** @param  array<string, mixed>  $data */
    public static function place(array $data): Order
    {
        $idempotencyKey = trim((string) ($data['idempotency_key'] ?? ''));
        if ($idempotencyKey === '') {
            $idempotencyKey = ShopCheckoutIdempotency::fallbackKey();
        }
        $hash = ShopCheckoutIdempotency::hash($idempotencyKey);
        $existing = ShopCheckoutIdempotency::findPlaced($idempotencyKey);
        if ($existing) {
            return $existing;
        }

        if ($hash !== '' && ! ShopCheckoutIdempotency::claim($hash)) {
            $waited = ShopCheckoutIdempotency::waitForPlaced($idempotencyKey);
            if ($waited) {
                return $waited;
            }
            ShopCheckoutIdempotency::busy();
        }

        try {
            [$lines, $member, $method] = self::validateCartAndResolveMethod($data);
            ShopForumCheckout::assertCheckout($lines, $member, $method);

            $order = DB::transaction(function () use ($data, $member, $method, $hash) {
                $lines = ShopCart::lines(true);
                if ($lines->isEmpty()) {
                    throw ValidationException::withMessages(['cart' => __('front.shop.cart_none_selected')]);
                }
                ShopForumCheckout::assertCheckout($lines, $member, $method);
                ShopForumCheckout::lockPaidThreads($lines);
                if ($member) {
                    $member = Customer::query()->lockForUpdate()->find($member->id);
                }

                [$data, $deliveryType, $store, $quote, $customer] = self::resolveDeliveryAndCustomer($data, $member, $lines);

                return self::persistOrderLinesAndEffects($data, $lines, $member, $customer, $method, $deliveryType, $store, $quote, $hash);
            });
        } catch (UniqueConstraintViolationException $e) {
            $replay = $hash === '' ? null : ShopCheckoutIdempotency::findPlaced($idempotencyKey);
            if ($replay) {
                ShopCheckoutIdempotency::remember($hash, (string) $replay->number);

                return $replay;
            }
            if ($hash !== '') {
                ShopCheckoutIdempotency::release($hash);
            }
            throw $e;
        } catch (\Throwable $e) {
            if ($hash !== '') {
                ShopCheckoutIdempotency::release($hash);
            }
            throw $e;
        }

        if ($hash !== '') {
            ShopCheckoutIdempotency::remember($hash, (string) $order->number);
        }

        return $order;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: Collection<int, array<string, mixed>>, 1: ?Customer, 2: PaymentMethod}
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
        $method = ShopPayments::resolveMethod($requested) ?? match ($requested) {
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
     * @param  Collection<int, array<string, mixed>>  $lines
     * @return array{0: array<string, mixed>, 1: string, 2: ?ShopPickupStore, 3: array<string, mixed>, 4: Customer}
     */
    private static function resolveDeliveryAndCustomer(array $data, ?Customer $member, Collection $lines): array
    {
        $forumCredits = isset($data['forum_credits']) ? (int) $data['forum_credits'] : null;
        if ($member && ShopForumCheckout::isDigitalCart($member)) {
            $quote = ShopCheckoutQuote::calculate($data['coupon_code'] ?? session('shop_coupon'), (int) ($data['points'] ?? session('shop_points', 0)), ShopDigital::DELIVERY, $forumCredits, $lines);

            return [ShopForumCheckout::digitalReceiver($data, $member), ShopDigital::DELIVERY, null, $quote, $member];
        }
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

        $quote = ShopCheckoutQuote::calculate($data['coupon_code'] ?? session('shop_coupon'), (int) ($data['points'] ?? session('shop_points', 0)), $deliveryType, $forumCredits, $lines);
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
     * @param  Collection<int, array<string, mixed>>  $lines
     * @param  array<string, mixed>  $quote
     */
    private static function persistOrderLinesAndEffects(
        array $data,
        Collection $lines,
        ?Customer $member,
        Customer $customer,
        PaymentMethod $method,
        string $deliveryType,
        ?ShopPickupStore $store,
        array $quote,
        string $idempotencyHash = '',
    ): Order {
        $groupId = $lines->first()['group_id'] ?? null;
        $seckillId = $lines->first()['seckill']?->id;
        $channel = ShopPayments::checkoutChannel($data['payment_method'] ?? null);

        $referrerId = DistributionAttribution::resolveReferrerId();
        if ($referrerId !== null && $referrerId === (int) $customer->id) {
            $referrerId = null;
        }

        $order = Order::query()->create([
            'customer_id' => $customer->id,
            'dist_referrer_id' => $referrerId,
            'number' => self::nextNumber(),
            'idempotency_key' => $idempotencyHash !== '' ? $idempotencyHash : null,
            'total_price' => $quote['payable'],
            'tax_amount' => $quote['tax'],
            'currency' => ShopMoney::code(),
            'shipping_price' => $quote['shipping'],
            'shipping_method' => in_array($deliveryType, ['pickup', ShopDigital::DELIVERY], true) ? $deliveryType : 'standard',
            'delivery_type' => $deliveryType,
            'pickup_store_id' => $store?->id,
            'pickup_code' => $store ? (string) random_int(100000, 999999) : null,
            'status' => $groupId ? OrderStatus::Processing : OrderStatus::New,
            'notes' => $data['notes'] ?? null,
            'discount_amount' => $quote['coupon'],
            'coupon_code' => $quote['coupon_code'] ?: null,
            'points_used' => $quote['points_used'],
            'points_discount' => $quote['points'],
            'payment_method' => $channel?->name() ?? $method->value,
            'paid_at' => ! $channel && in_array($method, [PaymentMethod::DemoOnline, PaymentMethod::Wallet], true) ? now() : null,
            'invoice_type' => $data['invoice_type'] ?? 'none',
            'invoice_title' => $data['invoice_title'] ?? null,
            'invoice_tax_no' => $data['invoice_tax_no'] ?? null,
            'receiver_name' => $data['name'],
            'receiver_phone' => $data['phone'],
            'group_id' => $groupId,
            'seckill_id' => $seckillId,
        ]);

        self::persistLines($order, $lines);

        if (! $channel && $method === PaymentMethod::Wallet && $member) {
            ShopWallet::add($member, -1 * (float) $quote['payable'], 'pay', $order->id);
        }

        if ($deliveryType !== ShopDigital::DELIVERY) {
            $rawCountry = UsRegionNormalizer::normalizeCountry($data['country'] ?? null);
            $countryEnum = CountryCode::tryFrom($rawCountry) ?? CountryCode::Us;
            $normalizedState = UsRegionNormalizer::normalizeState($data['state'] ?? null);
            $normalizedZip = UsRegionNormalizer::normalizeZip($data['zip'] ?? null);
            $order->address()->create([
                'country' => $countryEnum,
                'street' => $data['street'],
                'city' => $data['city'],
                'state' => $normalizedState ?? (string) ($data['state'] ?? ($data['name'].' / '.$data['phone'])),
                'zip' => $normalizedZip ?? (string) ($data['zip'] ?? ''),
            ]);
        }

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
            ShopCouponBook::redeem($order, $member, $customer, $quote['coupon_code']);
        }
        if ($member && $quote['points_used'] > 0) {
            ShopPoints::add($member, -$quote['points_used'], 'redeem', $order->id);
        }
        if ($groupId) {
            ShopGroupJoin::join((int) $groupId, $customer, $order);
        }

        ShopOrderTrace::query()->create([
            'order_id' => $order->id,
            'status' => 'created',
            'content' => '订单已提交',
            'happened_at' => now(),
        ]);

        ShopForumCheckout::afterPlaced($order, $member, $quote);

        $fresh = $order->fresh(['orderItems.product', 'customer', 'address', 'traces']);
        DB::afterCommit(function () use ($fresh, $method, $deliveryType): void {
            if ($fresh) {
                ShopNotifier::placed($fresh);
                if ($fresh->paid_at !== null) {
                    DistributionHooks::afterOrderPaid($fresh);
                }
                BusinessEventLogger::record('shop', 'order.placed', [
                    'order_id' => (int) $fresh->id,
                    'currency' => (string) $fresh->currency,
                    'amount' => round((float) $fresh->total_price, 2),
                    'payment_method' => $method->value,
                    'delivery_type' => $deliveryType,
                ]);
            }
        });

        return $fresh;
    }

    /** @param  Collection<int, array<string, mixed>>  $lines */
    private static function persistLines(Order $order, Collection $lines): void
    {
        foreach ($lines as $line) {
            $name = ShopCatalog::productName($line['product']->slug, $line['product']->name);
            OrderItem::query()->create([
                'order_id' => $order->id,
                'product_id' => $line['product']->id,
                'sku_id' => $line['sku']?->id,
                'sku_code' => $line['sku']?->sku ?: $line['product']->sku,
                'specs_label' => $line['specs_label'],
                'product_name' => $name,
                'qty' => $line['qty'],
                'unit_price' => $line['price'],
                'product_kind' => ShopDigital::kindOf($line['product'])->value,
            ]);

            if ($line['seckill']) {
                $target = ShopSeckill::query()->lockForUpdate()->find($line['seckill']->id);
                self::takeStock($target, (int) $line['qty'], false, $name);
            } elseif ($line['sku']) {
                $target = ProductSku::query()->lockForUpdate()->find($line['sku']->id);
                self::takeStock($target, (int) $line['qty'], ShopDigital::allowsBackorder($line['product']), $name);
            } else {
                $target = Product::query()->lockForUpdate()->find($line['product']->id);
                self::takeStock($target, (int) $line['qty'], ShopDigital::allowsBackorder($line['product']), $name);
            }

            Product::query()->whereKey($line['product']->id)->increment('sales_count', (int) $line['qty']);
        }
    }

    private static function takeStock(?Model $model, int $qty, bool $backorder, string $name): void
    {
        if (! $model) {
            throw ValidationException::withMessages(['cart' => __('front.shop.stock_short', ['name' => $name])]);
        }
        if ($backorder) {
            $model->decrement('qty', $qty);

            return;
        }
        $affected = $model->newQuery()->whereKey($model->getKey())->where('qty', '>=', $qty)->decrement('qty', $qty);
        if ($affected < 1) {
            throw ValidationException::withMessages(['cart' => __('front.shop.stock_short', ['name' => $name])]);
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
