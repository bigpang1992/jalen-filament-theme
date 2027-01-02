<?php

declare(strict_types=1);

namespace App\Enums\Distribution;

enum CommissionStatus: string
{
    case Pending = 'pending';
    case Frozen = 'frozen';
    case Settled = 'settled';
    case Cancelled = 'cancelled';
    case ClawedBack = 'clawed_back';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('distribution.enums.commission_status.pending'),
            self::Frozen => __('distribution.enums.commission_status.frozen'),
            self::Settled => __('distribution.enums.commission_status.settled'),
            self::Cancelled => __('distribution.enums.commission_status.cancelled'),
            self::ClawedBack => __('distribution.enums.commission_status.clawed_back'),
        };
    }
}
