<?php

declare(strict_types=1);

namespace App\Support\Shop\Payment;

use Illuminate\Http\Request;

abstract class AbstractChannel implements PaymentChannel
{
    /** @param  array<string, mixed>  $config */
    public function __construct(protected readonly array $config = []) {}

    public function isEnabled(): bool
    {
        return (bool) ($this->config['enabled'] ?? false);
    }

    public function requiresMember(): bool
    {
        return false;
    }

    public function verifyCallback(Request $request): PaymentReceipt
    {
        throw new PaymentException('callback_unsupported', 404);
    }
}
