<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Distribution\Regions\Pages;

use App\Filament\Resources\Shop\Distribution\Regions\DistRegionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

final class ManageDistRegions extends ManageRecords
{
    protected static string $resource = DistRegionResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
