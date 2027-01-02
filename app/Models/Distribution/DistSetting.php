<?php

declare(strict_types=1);

namespace App\Models\Distribution;

use App\Support\Distribution\DistributionSettings;
use Illuminate\Database\Eloquent\Model;

final class DistSetting extends Model
{
    protected $table = 'dist_settings';

    protected static function booted(): void
    {
        static::saved(static fn () => DistributionSettings::clearCache());
        static::deleted(static fn () => DistributionSettings::clearCache());
    }

    protected $fillable = [
        'enabled',
        'base_mode',
        'max_payout_rate',
        'peer_bonus_rate',
        'peer_bonus_depth',
        'region_max_rate',
        'settle_days',
        'cookie_days',
        'attribution_mode',
        'bind_mode',
        'self_buy_enabled',
        'min_withdraw',
        'daily_withdraw_limit',
        'withdraw_fee_rate',
        'tax_threshold',
        'auto_become_distributor',
        'allow_transfer_to_wallet',
        'allow_group_buy',
        'allow_seckill',
        'require_tax_over_threshold',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'max_payout_rate' => 'float',
        'peer_bonus_rate' => 'float',
        'peer_bonus_depth' => 'integer',
        'region_max_rate' => 'float',
        'settle_days' => 'integer',
        'cookie_days' => 'integer',
        'self_buy_enabled' => 'boolean',
        'min_withdraw' => 'float',
        'daily_withdraw_limit' => 'float',
        'withdraw_fee_rate' => 'float',
        'tax_threshold' => 'float',
        'auto_become_distributor' => 'boolean',
        'allow_transfer_to_wallet' => 'boolean',
        'allow_group_buy' => 'boolean',
        'allow_seckill' => 'boolean',
        'require_tax_over_threshold' => 'boolean',
    ];
}
