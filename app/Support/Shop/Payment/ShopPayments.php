<?php

declare(strict_types=1);

namespace App\Support\Shop\Payment;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\Shop\PaymentIntentStatus;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\ShopPaymentIntent;
use App\Support\AppModules;
use App\Support\Shop\ShopFulfillment;
use App\Support\ShopMoney;
use App\Support\ShopWallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ShopPayments
{
    /** @return list<string> */
    public static function checkoutMethods(): array
    {
        if (! AppModules::hasForum()) {
            return [PaymentMethod::CashOnDelivery->value, PaymentMethod::DemoOnline->value, PaymentMethod::Wallet->value];
        }

        return [PaymentMethod::CashOnDelivery->value, ...array_keys(PaymentRegistry::enabled())];
    }

    public static function resolveMethod(string $requested): ?PaymentMethod
    {
        if (! AppModules::hasForum() || in_array($requested, ['', PaymentMethod::CashOnDelivery->value], true)) {
            return null;
        }

        return (PaymentRegistry::find($requested) ?? self::reject('error_channel'))->method();
    }

    public static function checkoutChannel(?string $requested): ?PaymentChannel
    {
        return $requested === null ? null : PaymentRegistry::find($requested);
    }

    public static function isRefundable(Order $order): bool
    {
        if (self::isUnbackedDemo($order)) {
            return false;
        }
        $method = (string) $order->payment_method;
        if (in_array($method, [PaymentMethod::Wallet->value, PaymentMethod::DemoOnline->value], true)) {
            return true;
        }

        return AppModules::hasForum() && $method !== '' && $method !== PaymentMethod::CashOnDelivery->value
            && is_array(config('shop-payments.channels.'.$method));
    }

    /** 非本地环境的演示支付没有真实资金，不能折算成钱包余额。 */
    public static function isUnbackedDemo(?Order $order): bool
    {
        return $order !== null
            && (string) $order->payment_method === PaymentMethod::DemoOnline->value
            && AppModules::hasForum()
            && ! ShopWallet::allowsSelfRecharge();
    }

    public static function pay(Order $order, string $channelName, ?Customer $payer): PaymentInitiation
    {
        $channel = PaymentRegistry::find($channelName) ?? self::reject('error_channel');
        if ($channel->requiresMember() && (! $payer || (int) $payer->id !== (int) $order->customer_id)) {
            throw ValidationException::withMessages(['payment_method' => __('front.shop.wallet_login')]);
        }

        return DB::transaction(function () use ($order, $channel): PaymentInitiation {
            $locked = Order::query()->lockForUpdate()->find($order->id);
            if (! $locked || $locked->paid_at || $locked->status === OrderStatus::Cancelled) {
                self::reject('error_not_payable');
            }
            $locked->load('customer');
            ShopFulfillment::lockPaidThreads($locked);

            $intent = self::intentFor($locked, $channel);
            $initiation = $channel->initiate($intent, $locked);
            if ($initiation->receipt) {
                PaymentSettlement::settle($channel, $initiation->receipt);

                return $initiation;
            }
            $locked->forceFill(['payment_method' => $channel->name()])->save();

            return $initiation;
        });
    }

    private static function intentFor(Order $order, PaymentChannel $channel): ShopPaymentIntent
    {
        $amount = round((float) $order->total_price, 2);
        $currency = strtoupper((string) ($order->currency ?: ShopMoney::code()));
        if (! $order->currency) {
            $order->forceFill(['currency' => $currency])->save();
        }

        $pending = ShopPaymentIntent::query()
            ->where('order_id', $order->id)
            ->where('channel', $channel->name())
            ->where('status', PaymentIntentStatus::Pending->value)
            ->where('currency', $currency)
            ->lockForUpdate()
            ->latest('id')
            ->first();
        if ($pending && PaymentReceipt::cents($pending->amount) === PaymentReceipt::cents($amount)) {
            return $pending;
        }

        return ShopPaymentIntent::query()->create([
            'order_id' => $order->id,
            'channel' => $channel->name(),
            'reference' => 'PI'.Str::upper((string) Str::ulid()),
            'amount' => $amount,
            'currency' => $currency,
            'status' => PaymentIntentStatus::Pending,
        ]);
    }

    private static function reject(string $key): never
    {
        throw ValidationException::withMessages(['payment_method' => __('forum_commerce.'.$key)]);
    }
}
