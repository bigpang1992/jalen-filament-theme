<?php

namespace App\Filament\Resources\Landing\Pages\Pages;

use App\Filament\Resources\Landing\Pages\LandingPageResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLandingPages extends ListRecords
{
    protected static string $resource = LandingPageResource::class;

    protected function getActions(): array
    {
        return [CreateAction::make()];
    }
}
