<?php

declare(strict_types=1);

namespace App\Enums\Distribution;

enum RegionLevel: string
{
    case Country = 'country';
    case State = 'state';
    case County = 'county';
    case Zip = 'zip';

    public function label(): string
    {
        return match ($this) {
            self::Country => __('distribution.enums.region_level.country'),
            self::State => __('distribution.enums.region_level.state'),
            self::County => __('distribution.enums.region_level.county'),
            self::Zip => __('distribution.enums.region_level.zip'),
        };
    }
}
