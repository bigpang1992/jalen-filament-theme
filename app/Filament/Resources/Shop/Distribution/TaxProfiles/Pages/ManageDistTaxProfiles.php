<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Distribution\TaxProfiles\Pages;

use App\Filament\Resources\Shop\Distribution\TaxProfiles\DistTaxProfileResource;
use Filament\Resources\Pages\ManageRecords;

final class ManageDistTaxProfiles extends ManageRecords
{
    protected static string $resource = DistTaxProfileResource::class;
}
