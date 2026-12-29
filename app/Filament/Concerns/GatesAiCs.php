<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Support\AppModules;
use Jalen\FilamentTheme\Foundation\Concerns\HasResourcePermissions;
use UnitEnum;

trait GatesAiCs
{
    use HasResourcePermissions;

    public static function isDiscovered(): bool
    {
        return AppModules::hasCustomerService() && parent::isDiscovered();
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return (string) __('admin.group.ai_cs');
    }
}
