<?php

declare(strict_types=1);

namespace App\Enums\Distribution;

enum DividendPoolStatus: string
{
    case Draft = 'draft';
    case PendingReview = 'pending_review';
    case Distributed = 'distributed';
    case Reversed = 'reversed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => __('distribution.enums.pool_status.draft'),
            self::PendingReview => __('distribution.enums.pool_status.pending_review'),
            self::Distributed => __('distribution.enums.pool_status.distributed'),
            self::Reversed => __('distribution.enums.pool_status.reversed'),
        };
    }
}
