<?php

namespace App\Filament\Resources\Cms\Products\Pages;

use App\Filament\Resources\Cms\Products\CmsProductResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCmsProduct extends EditRecord
{
    protected static string $resource = CmsProductResource::class;

    protected function getActions(): array
    {
        return [DeleteAction::make()];
    }
}
