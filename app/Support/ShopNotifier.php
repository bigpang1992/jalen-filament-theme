<?php

namespace App\Support;

use App\Mail\ShopOrderNotice;
use App\Models\Shop\Order;
use Illuminate\Support\Facades\Mail;

/** 下单成功与发货状态变更时通知会员邮箱。不接短信、不接真实支付。 */
final class ShopNotifier
{
    public static function placed(Order $order): void
    {
        self::send($order, 'placed', __('front.shop.order_mail_placed_body', ['number' => $order->number]));
    }

    public static function shipped(Order $order): void
    {
        self::send($order, 'shipped', __('front.shop.order_mail_shipped_body', ['number' => $order->number]));
    }

    public static function payment(Order $order, string $summary): void
    {
        self::send($order, 'payment', $summary);
    }

    private static function send(Order $order, string $event, string $summary): void
    {
        $order->loadMissing('customer');
        $email = trim((string) ($order->customer->email ?? ''));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        Mail::to($email)->queue(new ShopOrderNotice(
            event: $event,
            number: (string) $order->number,
            totalLabel: ShopMoney::format((float) $order->total_price),
            summary: $summary,
        ));
    }
}
