<?php

use App\Support\Shop\Payment\DemoChannel;
use App\Support\Shop\Payment\HmacChannel;
use App\Support\Shop\Payment\StripeChannel;
use App\Support\Shop\Payment\WalletChannel;

return [
    // 通道名 => 实现 PaymentChannel 的类。新增通道在此登记。
    'channels' => [
        DemoChannel::NAME => [
            'driver' => DemoChannel::class,
            // 未设置时仅 local/testing 开启。
            'enabled' => env('SHOP_PAYMENT_DEMO_ENABLED') === null ? null : (bool) env('SHOP_PAYMENT_DEMO_ENABLED'),
        ],
        WalletChannel::NAME => [
            'driver' => WalletChannel::class,
            'enabled' => (bool) env('SHOP_PAYMENT_WALLET_ENABLED', true),
        ],
        StripeChannel::NAME => [
            'driver' => StripeChannel::class,
            'enabled' => (bool) env('SHOP_PAYMENT_STRIPE_ENABLED', false),
            'secret' => (string) env('STRIPE_SECRET', ''),
            'webhook_secret' => (string) env('STRIPE_WEBHOOK_SECRET', ''),
            'tolerance' => (int) env('STRIPE_WEBHOOK_TOLERANCE', 300),
            'payment_method_types' => array_values(array_filter(array_map(
                static fn (string $type): string => trim($type),
                explode(',', (string) env('STRIPE_PAYMENT_METHOD_TYPES', 'card')),
            ))),
        ],
        HmacChannel::NAME => [
            'driver' => HmacChannel::class,
            'enabled' => (bool) env('SHOP_PAYMENT_HMAC_ENABLED', false),
            'secret' => (string) env('SHOP_PAYMENT_HMAC_SECRET', ''),
            'pay_url' => (string) env('SHOP_PAYMENT_HMAC_PAY_URL', ''),
            'tolerance' => (int) env('SHOP_PAYMENT_HMAC_TOLERANCE', 300),
        ],
    ],

    // 订单取消或已支付后才到账的款项：refund 标记待退款；wallet 才自动转入会员钱包。
    'late_payment' => env('SHOP_PAYMENT_LATE_POLICY', 'refund'),

    'delivery' => [
        'max_attempts' => (int) env('SHOP_DELIVERY_MAX_ATTEMPTS', 5),
    ],
];
