<?php

declare(strict_types=1);

namespace App\Support\Shop\Payment;

use App\Enums\PaymentMethod;
use App\Models\Shop\Order;
use App\Models\Shop\ShopPaymentIntent;
use App\Support\FrontLocale;
use Illuminate\Http\Request;
use Stripe\Exception\SignatureVerificationException;
use Stripe\StripeClient;
use Stripe\Webhook;
use UnexpectedValueException;

/**
 * Stripe Checkout 一次性支付通道（海外市场主力网关）。
 * 复用统一 PaymentChannel / PaymentSettlement 入账真源，避免与现有订单体系分账。
 */
final class StripeChannel extends AbstractChannel
{
    public const NAME = 'stripe';

    public const SIGNATURE_HEADER = 'Stripe-Signature';

    private const SETTLE_EVENTS = [
        'checkout.session.completed',
        'checkout.session.async_payment_succeeded',
    ];

    private ?StripeClient $client = null;

    public function __construct(array $config = [], ?StripeClient $client = null)
    {
        parent::__construct($config);
        $this->client = $client;
    }

    public function name(): string
    {
        return self::NAME;
    }

    public function label(): string
    {
        return (string) __('forum_commerce.channel_stripe');
    }

    public function isEnabled(): bool
    {
        return parent::isEnabled()
            && $this->secret() !== ''
            && $this->webhookSecret() !== '';
    }

    public function method(): PaymentMethod
    {
        return PaymentMethod::CreditCard;
    }

    public function initiate(ShopPaymentIntent $intent, Order $order): PaymentInitiation
    {
        if (! $this->isEnabled()) {
            throw new PaymentException('channel_disabled', 404);
        }

        $locale = FrontLocale::normalize(app()->getLocale());
        $currency = strtolower((string) $intent->currency);
        $unitAmount = PaymentReceipt::minorUnits($intent->amount, $currency);
        $successUrl = route('front.shop.checkout.success', ['locale' => $locale, 'number' => $order->number]).'?stripe=return';
        $cancelUrl = route('front.shop.order', ['locale' => $locale, 'number' => $order->number]).'?stripe=cancel';
        $methodTypes = $this->paymentMethodTypes();

        $session = $this->stripeClient()->checkout->sessions->create([
            'mode' => 'payment',
            'payment_method_types' => $methodTypes,
            'client_reference_id' => (string) $intent->reference,
            'customer_email' => $order->customer?->email ?: null,
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => $currency,
                    'unit_amount' => $unitAmount,
                    'product_data' => [
                        'name' => 'Order '.$order->number,
                    ],
                ],
            ]],
            'metadata' => [
                'reference' => (string) $intent->reference,
                'order_number' => (string) $order->number,
            ],
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
        ]);

        $redirectUrl = is_string($session->url ?? null) ? $session->url : null;
        if ($redirectUrl === null || ! str_starts_with($redirectUrl, 'https://')) {
            throw new PaymentException('stripe_session_failed', 502);
        }

        return new PaymentInitiation(redirectUrl: $redirectUrl);
    }

    public function verifyCallback(Request $request): PaymentReceipt
    {
        if (! $this->isEnabled()) {
            throw new PaymentException('channel_disabled', 404);
        }

        $signature = (string) $request->header(self::SIGNATURE_HEADER, '');
        if ($signature === '') {
            throw new PaymentException('invalid_signature', 401);
        }

        $tolerance = max(1, (int) ($this->config['tolerance'] ?? 300));
        try {
            $event = Webhook::constructEvent(
                (string) $request->getContent(),
                $signature,
                $this->webhookSecret(),
                $tolerance,
            );
        } catch (SignatureVerificationException|UnexpectedValueException) {
            throw new PaymentException('invalid_signature', 401);
        }

        if (! in_array($event->type, self::SETTLE_EVENTS, true)) {
            throw PaymentException::ignored('unsupported_event');
        }

        $session = $event->data->object;
        $paymentStatus = (string) ($session->payment_status ?? '');
        if ($paymentStatus !== 'paid') {
            // 异步扣款（如 SEPA/ACH/Konbini）的 completed 事件初始为 unpaid，返回 200 等待后续 async_payment_succeeded。
            throw PaymentException::ignored('awaiting_payment');
        }

        $reference = trim((string) ($session->metadata->reference ?? $session->client_reference_id ?? ''));
        $transactionId = trim((string) ($session->payment_intent ?? $session->id ?? ''));
        $amountTotal = $session->amount_total ?? null;
        $currency = strtoupper(trim((string) ($session->currency ?? '')));

        if ($reference === '' || $transactionId === '' || ! is_int($amountTotal) || $amountTotal <= 0 || $currency === '') {
            throw new PaymentException('invalid_payload');
        }

        return new PaymentReceipt($reference, $transactionId, $amountTotal, $currency);
    }

    private function stripeClient(): StripeClient
    {
        return $this->client ??= new StripeClient($this->secret());
    }

    private function secret(): string
    {
        return trim((string) ($this->config['secret'] ?? ''));
    }

    private function webhookSecret(): string
    {
        return trim((string) ($this->config['webhook_secret'] ?? ''));
    }

    /** @return list<string> */
    private function paymentMethodTypes(): array
    {
        $types = array_values(array_filter(
            array_map(static fn (mixed $v): string => strtolower(trim((string) $v)), (array) ($this->config['payment_method_types'] ?? ['card'])),
            static fn (string $v): bool => $v !== '',
        ));

        return $types !== [] ? $types : ['card'];
    }
}
