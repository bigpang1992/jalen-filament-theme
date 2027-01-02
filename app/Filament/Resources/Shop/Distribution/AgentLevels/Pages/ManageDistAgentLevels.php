<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Distribution\AgentLevels\Pages;

use App\Filament\Resources\Shop\Distribution\AgentLevels\DistAgentLevelResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

final class ManageDistAgentLevels extends ManageRecords
{
    protected static string $resource = DistAgentLevelResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
