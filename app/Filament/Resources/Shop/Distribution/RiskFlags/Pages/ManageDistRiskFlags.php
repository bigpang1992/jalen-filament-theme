<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Distribution\RiskFlags\Pages;

use App\Filament\Resources\Shop\Distribution\RiskFlags\DistRiskFlagResource;
use Filament\Resources\Pages\ManageRecords;

final class ManageDistRiskFlags extends ManageRecords
{
    protected static string $resource = DistRiskFlagResource::class;
}
