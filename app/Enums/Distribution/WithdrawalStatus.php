<?php

declare(strict_types=1);

namespace App\Enums\Distribution;

enum WithdrawalStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Paid = 'paid';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('distribution.enums.withdrawal_status.pending'),
            self::Approved => __('distribution.enums.withdrawal_status.approved'),
            self::Paid => __('distribution.enums.withdrawal_status.paid'),
            self::Rejected => __('distribution.enums.withdrawal_status.rejected'),
            self::Cancelled => __('distribution.enums.withdrawal_status.cancelled'),
        };
    }
}
