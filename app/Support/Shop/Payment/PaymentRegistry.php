<?php

declare(strict_types=1);

namespace App\Support\Shop\Payment;

use App\Support\AppModules;

final class PaymentRegistry
{
    /** @return array<string, PaymentChannel> */
    public static function enabled(): array
    {
        if (! AppModules::hasForum()) {
            return [];
        }
        $out = [];
        foreach ((array) config('shop-payments.channels', []) as $name => $config) {
            $channel = self::make((array) $config);
            if ($channel?->isEnabled()) {
                $out[(string) $name] = $channel;
            }
        }

        return $out;
    }

    public static function find(string $name): ?PaymentChannel
    {
        if (! AppModules::hasForum()) {
            return null;
        }
        $config = config('shop-payments.channels.'.$name);
        if (! is_array($config) || str_contains($name, '.')) {
            return null;
        }
        $channel = self::make($config);

        return $channel?->isEnabled() ? $channel : null;
    }

    /** 已停用的通道仍需在历史订单上显示名称。 */
    public static function label(string $name): ?string
    {
        $config = str_contains($name, '.') ? null : config('shop-payments.channels.'.$name);

        return is_array($config) ? self::make($config)?->label() : null;
    }

    /** @return array<string, PaymentChannel> */
    public static function availableTo(bool $isMember): array
    {
        return array_filter(self::enabled(), fn (PaymentChannel $channel): bool => $isMember || ! $channel->requiresMember());
    }

    /** @param  array<string, mixed>  $config */
    private static function make(array $config): ?PaymentChannel
    {
        $driver = $config['driver'] ?? null;
        if (! is_string($driver) || ! is_subclass_of($driver, PaymentChannel::class)) {
            return null;
        }

        return new $driver($config);
    }
}
