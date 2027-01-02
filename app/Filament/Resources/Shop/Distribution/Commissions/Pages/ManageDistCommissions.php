<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Distribution\Commissions\Pages;

use App\Filament\Resources\Shop\Distribution\Commissions\DistCommissionResource;
use Filament\Resources\Pages\ManageRecords;

final class ManageDistCommissions extends ManageRecords
{
    protected static string $resource = DistCommissionResource::class;
}
