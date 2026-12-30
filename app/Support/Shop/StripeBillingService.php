<?php

declare(strict_types=1);

namespace App\Support\Shop;

use App\Exceptions\BillingException;
use App\Models\Shop\Customer;
use App\Support\FrontLocale;

/**
 * 基于 Laravel Cashier 的海外周期订阅与账单门户服务。
 * 与一次性订单支付通道（StripeChannel）分工明确：订阅走 Cashier，订单走 PaymentSettlement。
 */
final class StripeBillingService
{
    public static function isConfigured(): bool
    {
        return trim((string) config('cashier.secret', '')) !== ''
            && trim((string) config('cashier.webhook.secret', '')) !== '';
    }

    public static function hasActiveSubscription(Customer $customer, string $type = 'default'): bool
    {
        return $customer->subscribed($type);
    }

    /**
     * 生成 Stripe Checkout 订阅会话 URL。
     */
    public static function createSubscriptionCheckoutUrl(
        Customer $customer,
        string $priceId,
        string $type = 'default',
        ?string $successUrl = null,
        ?string $cancelUrl = null,
        ?int $trialDays = null,
    ): string {
        if (! self::isConfigured()) {
            throw new BillingException('stripe_cashier_not_configured', 503, 'Stripe Cashier is not configured.');
        }

        $builder = $customer->newSubscription($type, $priceId);
        if ($trialDays !== null && $trialDays > 0) {
            $builder->trialDays($trialDays);
        }

        $accountUrl = route('front.shop.account', ['locale' => FrontLocale::normalize(app()->getLocale())]);
        $checkout = $builder->checkout([
            'success_url' => $successUrl ?? $accountUrl.'?subscription=success',
            'cancel_url' => $cancelUrl ?? $accountUrl.'?subscription=cancel',
        ]);

        return (string) $checkout->asStripeCheckoutSession()->url;
    }

    /**
     * 生成 Stripe Billing Portal 自助账单管理 URL。
     */
    public static function billingPortalUrl(Customer $customer, ?string $returnUrl = null): string
    {
        if (! self::isConfigured()) {
            throw new BillingException('stripe_cashier_not_configured', 503, 'Stripe Cashier is not configured.');
        }

        return $customer->billingPortalUrl($returnUrl ?? route('front.shop.account', ['locale' => FrontLocale::normalize(app()->getLocale())]));
    }

    public static function cancelSubscription(Customer $customer, string $type = 'default'): void
    {
        $subscription = $customer->subscription($type);
        if ($subscription !== null && ! $subscription->canceled()) {
            $subscription->cancel();
        }
    }

    public static function resumeSubscription(Customer $customer, string $type = 'default'): void
    {
        $subscription = $customer->subscription($type);
        if ($subscription !== null && $subscription->onGracePeriod()) {
            $subscription->resume();
        }
    }
}
