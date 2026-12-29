<?php

declare(strict_types=1);

namespace App\Support\Shop\Payment;

use App\Enums\Forum\ForumNoticeType;
use App\Enums\PaymentMethod;
use App\Enums\Shop\PaymentIntentStatus;
use App\Filament\Resources\Forum\LatePayments\LatePaymentsResource;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\ShopPaymentIntent;
use App\Support\Forum\ForumNotifier;
use App\Support\FrontNotify;
use App\Support\ShopCheckout;
use App\Support\ShopMoney;
use App\Support\ShopNotifier;
use App\Support\ShopWallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

/** 订单取消或已由其它通道支付后才到账的款项处理。 */
final class LatePayments
{
    public const POLICY_WALLET = 'wallet';

    public const POLICY_REFUND = 'refund';

    public const WALLET_REASON = 'late_payment';

    public const REFUND_REASON = 'late_payment_refund';

    private const WALLET_CEILING = 99999999.99;

    /** 在已锁定订单和支付单的入账事务内调用。 */
    public static function handle(Order $order, ShopPaymentIntent $intent, PaymentChannel $channel): void
    {
        $customer = $order->customer_id ? Customer::query()->lockForUpdate()->find($order->customer_id) : null;
        $credited = $customer !== null && self::canCredit($customer, $intent, $channel);
        if ($credited) {
            ShopWallet::add($customer, (float) $intent->amount, self::WALLET_REASON, (int) $order->id);
            $intent->forceFill(['status' => PaymentIntentStatus::Credited])->save();
        }

        Log::warning('shop.payment.unapplied', [
            'order_id' => $order->id,
            'intent_id' => $intent->id,
            'channel' => $channel->name(),
            'resolution' => $intent->status->value,
        ]);

        $status = $intent->status;
        ShopCheckout::addTrace($order, 'late_payment', $credited ? '收到无法入账的付款，已转入钱包余额' : '收到无法入账的付款，等待退款');
        self::notifyBuyer($order, $customer, $intent, $status);

        $number = (string) $order->number;
        $amount = ShopMoney::format((float) $intent->amount);
        DB::afterCommit(fn () => FrontNotify::notifyAdmins(
            'forum.view',
            (string) __('forum_common.late_payment_admin_title'),
            (string) __('forum_common.late_payment_admin_body', ['number' => $number, 'amount' => $amount, 'status' => $status->getLabel()]),
            self::adminUrl(),
        ));
    }

    public static function markRefunded(ShopPaymentIntent $intent): bool
    {
        return DB::transaction(function () use ($intent): bool {
            $order = Order::withTrashed()->lockForUpdate()->findOrFail($intent->order_id);
            $locked = ShopPaymentIntent::query()->lockForUpdate()->findOrFail($intent->id);
            if (! in_array($locked->status, [PaymentIntentStatus::Unapplied, PaymentIntentStatus::Credited], true)) {
                return false;
            }

            $customer = $order->customer_id ? Customer::query()->lockForUpdate()->find($order->customer_id) : null;
            if ($locked->status === PaymentIntentStatus::Credited && $customer) {
                self::clawback($customer, (float) $locked->amount, (int) $order->id);
            }

            $locked->forceFill(['status' => PaymentIntentStatus::Refunded])->save();
            ShopCheckout::addTrace($order, 'late_payment', '无法入账的付款已退回');
            self::notifyBuyer($order, $customer, $locked, PaymentIntentStatus::Refunded);

            return true;
        });
    }

    private static function clawback(Customer $customer, float $amount, int $orderId): void
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            return;
        }

        $locked = Customer::query()->lockForUpdate()->find($customer->id);
        if (! $locked) {
            return;
        }

        $shortfall = round(max(0, $amount - max(0, (float) $locked->balance)), 2);
        if ($shortfall > 0 && Schema::hasColumn('customers', 'wallet_debt')) {
            $locked->forceFill([
                'wallet_debt' => round((float) $locked->wallet_debt + $shortfall, 2),
            ])->save();
        }
        ShopWallet::add($locked, -$amount, self::REFUND_REASON, $orderId, false);
        if ($shortfall > 0) {
            Log::warning('shop.payment.late_refund_shortfall', [
                'customer_id' => $locked->id,
                'order_id' => $orderId,
                'shortfall' => $shortfall,
            ]);
        }
    }

    private static function canCredit(Customer $customer, ShopPaymentIntent $intent, PaymentChannel $channel): bool
    {
        $amount = (float) $intent->amount;

        return config('shop-payments.late_payment', self::POLICY_REFUND) === self::POLICY_WALLET
            && $customer->isMember()
            && $amount > 0
            && (float) $customer->balance + $amount <= self::WALLET_CEILING
            && strtoupper((string) $intent->currency) === ShopMoney::code()
            && ($channel->method() !== PaymentMethod::DemoOnline || ShopWallet::allowsSelfRecharge());
    }

    private static function notifyBuyer(Order $order, ?Customer $customer, ShopPaymentIntent $intent, PaymentIntentStatus $status): void
    {
        if (! $customer) {
            return;
        }
        if ($customer->isMember()) {
            $type = match ($status) {
                PaymentIntentStatus::Credited => ForumNoticeType::PaymentCredited,
                PaymentIntentStatus::Refunded => ForumNoticeType::PaymentRefunded,
                default => ForumNoticeType::PaymentRefundPending,
            };
            ForumNotifier::send((int) $customer->id, $type->value, null, null);
        }

        $summary = self::describe($intent, $status, (string) $order->number);
        $order->setRelation('customer', $customer);
        DB::afterCommit(function () use ($order, $summary): void {
            try {
                ShopNotifier::payment($order, $summary);
            } catch (Throwable $e) {
                report($e);
            }
        });
    }

    /** @return list<string> */
    public static function notesFor(Order $order): array
    {
        return ShopPaymentIntent::query()
            ->where('order_id', $order->id)
            ->whereIn('status', PaymentIntentStatus::late())
            ->orderBy('id')
            ->get()
            ->map(fn (ShopPaymentIntent $intent): string => self::describe($intent, null, (string) $order->number))
            ->all();
    }

    private static function describe(ShopPaymentIntent $intent, ?PaymentIntentStatus $status = null, string $number = ''): string
    {
        $status ??= $intent->status;

        return (string) __('forum_common.late_payment_'.$status->value, [
            'number' => $number,
            'amount' => ShopMoney::format((float) $intent->amount),
        ]);
    }

    private static function adminUrl(): ?string
    {
        try {
            return LatePaymentsResource::getUrl('index', panel: 'admin');
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }
}
