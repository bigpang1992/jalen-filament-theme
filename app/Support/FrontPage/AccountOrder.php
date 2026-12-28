<?php

declare(strict_types=1);

namespace App\Support\FrontPage;

use App\Enums\OrderStatus;
use App\Models\Shop\Order;
use App\Support\Shop\Payment\PaymentRegistry;

final class AccountOrder
{
    public static function payLabel(Order $order, bool $forumTrade): ?string
    {
        $method = (string) $order->payment_method;
        if ($method === '') {
            return null;
        }
        if ($forumTrade && ($label = PaymentRegistry::label($method)) !== null) {
            return $label;
        }

        return (string) match ($method) {
            'demo_online' => __('front.shop.pay_demo'),
            'wallet' => __('front.shop.pay_wallet'),
            default => __('front.shop.cod'),
        };
    }

    public static function tone(Order $order): ?string
    {
        return match ($order->status) {
            OrderStatus::New, OrderStatus::Processing => 'warn',
            OrderStatus::Delivered => 'ok',
            OrderStatus::Cancelled => 'muted',
            default => null,
        };
    }
}
