<?php

declare(strict_types=1);

namespace App\Enums\Distribution;

enum CommissionSourceType: string
{
    case Differential = 'differential';
    case Peer = 'peer';
    case Region = 'region';

    public function label(): string
    {
        return match ($this) {
            self::Differential => __('distribution.enums.source.differential'),
            self::Peer => __('distribution.enums.source.peer'),
            self::Region => __('distribution.enums.source.region'),
        };
    }
}
