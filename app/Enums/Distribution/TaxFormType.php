<?php

declare(strict_types=1);

namespace App\Enums\Distribution;

enum TaxFormType: string
{
    case W9 = 'w9';
    case W8ben = 'w8ben';

    public function label(): string
    {
        return match ($this) {
            self::W9 => 'W-9 (US Person)',
            self::W8ben => 'W-8BEN (Non-US)',
        };
    }
}
