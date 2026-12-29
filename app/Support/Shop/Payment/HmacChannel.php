<?php

declare(strict_types=1);

namespace App\Support\Shop\Payment;

use App\Enums\PaymentMethod;
use App\Models\Shop\Order;
use App\Models\Shop\ShopPaymentIntent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/** 通用 HMAC-SHA256 签名通道示例，默认关闭，不对应任何真实支付机构。回调必须带 nonce。 */
final class HmacChannel extends AbstractChannel
{
    public const NAME = 'hmac';

    public const SIGNATURE_HEADER = 'X-Payment-Signature';

    private const FIELDS = ['reference', 'transaction_id', 'amount', 'currency', 'status', 'timestamp', 'nonce'];

    private const MIN_SECRET = 32;

    private const MIN_NONCE = 16;

    public function name(): string
    {
        return self::NAME;
    }

    public function label(): string
    {
        return (string) __('forum_commerce.channel_hmac');
    }

    public function isEnabled(): bool
    {
        return parent::isEnabled() && strlen($this->secret()) >= self::MIN_SECRET;
    }

    public function method(): PaymentMethod
    {
        return PaymentMethod::BankTransfer;
    }

    public function initiate(ShopPaymentIntent $intent, Order $order): PaymentInitiation
    {
        $url = (string) ($this->config['pay_url'] ?? '');
        if (! str_starts_with($url, 'https://')) {
            return new PaymentInitiation;
        }
        $query = http_build_query([
            'reference' => $intent->reference,
            'amount' => number_format((float) $intent->amount, 2, '.', ''),
            'currency' => $intent->currency,
        ]);

        return new PaymentInitiation(redirectUrl: $url.(str_contains($url, '?') ? '&' : '?').$query);
    }

    public function verifyCallback(Request $request): PaymentReceipt
    {
        if (! $this->isEnabled()) {
            throw new PaymentException('channel_disabled', 404);
        }

        $payload = [];
        foreach (self::FIELDS as $field) {
            $value = $request->input($field);
            if (! is_scalar($value) || (string) $value === '') {
                throw new PaymentException('invalid_payload');
            }
            $payload[$field] = (string) $value;
        }

        $signature = (string) $request->header(self::SIGNATURE_HEADER, '');
        if (! hash_equals(self::sign($payload, $this->secret()), $signature)) {
            throw new PaymentException('invalid_signature', 401);
        }

        $tolerance = max(1, (int) ($this->config['tolerance'] ?? 300));
        if (! ctype_digit($payload['timestamp']) || abs(now()->getTimestamp() - (int) $payload['timestamp']) > $tolerance) {
            throw new PaymentException('expired_signature', 401);
        }
        if (strlen($payload['nonce']) < self::MIN_NONCE || strlen($payload['nonce']) > 80) {
            throw new PaymentException('invalid_payload');
        }
        if (! Cache::add(self::nonceKey($payload['nonce']), 1, $tolerance + 5)) {
            throw new PaymentException('replayed_signature', 401);
        }
        if ($payload['status'] !== 'paid') {
            throw new PaymentException('unsupported_status');
        }
        if (preg_match('/^\d{1,10}(\.\d{1,2})?$/', $payload['amount']) !== 1 || strlen($payload['transaction_id']) > 120) {
            throw new PaymentException('invalid_payload');
        }

        return new PaymentReceipt($payload['reference'], $payload['transaction_id'], PaymentReceipt::cents($payload['amount']), $payload['currency']);
    }

    /** @param  array<string, string>  $payload */
    public static function sign(array $payload, string $secret): string
    {
        $parts = [];
        foreach (self::FIELDS as $field) {
            $parts[] = $field.'='.rawurlencode((string) ($payload[$field] ?? ''));
        }

        return hash_hmac('sha256', implode('&', $parts), $secret);
    }

    private static function nonceKey(string $nonce): string
    {
        return 'shop:pay:hmac:nonce:'.hash('sha256', $nonce);
    }

    private function secret(): string
    {
        return (string) ($this->config['secret'] ?? '');
    }
}
