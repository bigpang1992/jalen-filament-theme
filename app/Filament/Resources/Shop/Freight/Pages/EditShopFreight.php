<?php

namespace App\Filament\Resources\Shop\Freight\Pages;

use App\Filament\Resources\Shop\Freight\ShopFreightResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditShopFreight extends EditRecord
{
    protected static string $resource = ShopFreightResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
