<?php

declare(strict_types=1);

namespace App\Support\Distribution;

use App\Models\Distribution\DistSetting;
use App\Support\AppModules;
use App\Support\TableExists;

final class DistributionSettings
{
    private static ?DistSetting $cached = null;

    public static function current(): DistSetting
    {
        if (! TableExists::has('dist_settings')) {
            return self::defaults();
        }

        if (self::$cached !== null) {
            return self::$cached;
        }

        $row = DistSetting::query()->orderBy('id')->first();

        return self::$cached = ($row ?? self::defaults());
    }

    public static function clearCache(): void
    {
        self::$cached = null;
    }

    public static function isEnabled(): bool
    {
        if (! AppModules::hasStorefront() || ! TableExists::has('dist_settings')) {
            return false;
        }

        return (bool) self::current()->enabled;
    }

    public static function defaults(): DistSetting
    {
        return new DistSetting([
            'enabled' => false,
            'base_mode' => 'net',
            'max_payout_rate' => 30.00,
            'peer_bonus_rate' => 2.00,
            'peer_bonus_depth' => 2,
            'region_max_rate' => 8.00,
            'settle_days' => 14,
            'cookie_days' => 30,
            'attribution_mode' => 'last',
            'bind_mode' => 'register',
            'self_buy_enabled' => false,
            'min_withdraw' => 50.00,
            'daily_withdraw_limit' => 0.00,
            'withdraw_fee_rate' => 0.00,
            'tax_threshold' => 600.00,
            'auto_become_distributor' => true,
            'allow_transfer_to_wallet' => true,
            'allow_group_buy' => true,
            'allow_seckill' => true,
            'require_tax_over_threshold' => false,
        ]);
    }
}
