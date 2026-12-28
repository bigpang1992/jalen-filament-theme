<?php

declare(strict_types=1);

namespace App\Support\Shop\Fulfillment;

use App\Enums\ProductKind;

final class FulfillmentRegistry
{
    /** @var array<string, FulfillmentStrategy>|null */
    private static ?array $strategies = null;

    public static function register(FulfillmentStrategy $strategy): void
    {
        self::boot();
        self::$strategies[$strategy->kind()->value] = $strategy;
    }

    public static function find(ProductKind $kind): ?FulfillmentStrategy
    {
        self::boot();

        return self::$strategies[$kind->value] ?? null;
    }

    /** @return list<FulfillmentStrategy> */
    public static function all(): array
    {
        self::boot();

        return array_values(self::$strategies ?? []);
    }

    public static function flush(): void
    {
        self::$strategies = null;
    }

    private static function boot(): void
    {
        if (self::$strategies !== null) {
            return;
        }
        self::$strategies = [];
        foreach ([new VirtualFulfillment, new MembershipFulfillment, new PaidThreadFulfillment] as $strategy) {
            self::$strategies[$strategy->kind()->value] = $strategy;
        }
    }
}
