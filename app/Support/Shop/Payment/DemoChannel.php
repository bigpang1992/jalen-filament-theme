<?php

declare(strict_types=1);

namespace App\Support\Shop\Payment;

use App\Enums\PaymentMethod;
use App\Models\Shop\Order;
use App\Models\Shop\ShopPaymentIntent;
use App\Support\ShopWallet;

final class DemoChannel extends AbstractChannel
{
    public const NAME = PaymentMethod::DemoOnline->value;

    public function name(): string
    {
        return self::NAME;
    }

    public function isEnabled(): bool
    {
        $enabled = $this->config['enabled'] ?? null;

        return $enabled === null ? ShopWallet::allowsSelfRecharge() : (bool) $enabled;
    }

    public function label(): string
    {
        return (string) __('front.shop.pay_demo');
    }

    public function method(): PaymentMethod
    {
        return PaymentMethod::DemoOnline;
    }

    public function initiate(ShopPaymentIntent $intent, Order $order): PaymentInitiation
    {
        return new PaymentInitiation(PaymentReceipt::forIntent($intent, 'DEMO-'.$intent->reference));
    }
}
