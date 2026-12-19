<?php

namespace App\Filament\Resources\Cms\Cases\Pages;

use App\Filament\Resources\Cms\Cases\CaseResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCases extends ListRecords
{
    protected static string $resource = CaseResource::class;

    protected function getActions(): array
    {
        return [CreateAction::make()];
    }
}
