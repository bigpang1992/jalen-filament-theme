<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Distribution\RegionAgents\Pages;

use App\Filament\Resources\Shop\Distribution\RegionAgents\DistRegionAgentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

final class ManageDistRegionAgents extends ManageRecords
{
    protected static string $resource = DistRegionAgentResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
