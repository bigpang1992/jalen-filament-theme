<?php

namespace App\Filament\Resources\Cms\Products\Pages;

use App\Filament\Resources\Cms\Products\CmsProductResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCmsProducts extends ListRecords
{
    protected static string $resource = CmsProductResource::class;

    protected function getActions(): array
    {
        return [CreateAction::make()];
    }
}
