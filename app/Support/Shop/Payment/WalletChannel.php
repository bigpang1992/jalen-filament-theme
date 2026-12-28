<?php

declare(strict_types=1);

namespace App\Support\Shop\Payment;

use App\Enums\PaymentMethod;
use App\Models\Shop\Order;
use App\Models\Shop\ShopPaymentIntent;
use App\Support\ShopWallet;
use Illuminate\Validation\ValidationException;

final class WalletChannel extends AbstractChannel
{
    public const NAME = PaymentMethod::Wallet->value;

    public function name(): string
    {
        return self::NAME;
    }

    public function label(): string
    {
        return (string) __('front.shop.pay_wallet');
    }

    public function requiresMember(): bool
    {
        return true;
    }

    public function method(): PaymentMethod
    {
        return PaymentMethod::Wallet;
    }

    public function initiate(ShopPaymentIntent $intent, Order $order): PaymentInitiation
    {
        $customer = $order->customer;
        if (! $customer || ! $customer->isMember()) {
            throw ValidationException::withMessages(['payment_method' => __('front.shop.wallet_login')]);
        }
        ShopWallet::add($customer, -1 * (float) $intent->amount, 'pay', (int) $order->id);

        return new PaymentInitiation(PaymentReceipt::forIntent($intent, 'WALLET-'.$intent->reference));
    }
}
