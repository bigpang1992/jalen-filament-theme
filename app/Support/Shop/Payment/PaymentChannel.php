<?php

declare(strict_types=1);

namespace App\Support\Shop\Payment;

use App\Enums\PaymentMethod;
use App\Models\Shop\Order;
use App\Models\Shop\ShopPaymentIntent;
use Illuminate\Http\Request;

interface PaymentChannel
{
    public function name(): string;

    public function label(): string;

    public function isEnabled(): bool;

    public function requiresMember(): bool;

    /** 写入 payments.method 的记账方式。 */
    public function method(): PaymentMethod;

    /** 在订单行锁事务内调用；同步通道直接返回回执。 */
    public function initiate(ShopPaymentIntent $intent, Order $order): PaymentInitiation;

    /**
     * 校验回调签名并解析回执。
     *
     * @throws PaymentException
     */
    public function verifyCallback(Request $request): PaymentReceipt;
}
