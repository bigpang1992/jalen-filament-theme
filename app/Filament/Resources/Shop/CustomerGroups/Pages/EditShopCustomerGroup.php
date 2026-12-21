<?php

namespace App\Filament\Resources\Shop\CustomerGroups\Pages;

use App\Filament\Resources\Shop\CustomerGroups\ShopCustomerGroupResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditShopCustomerGroup extends EditRecord
{
    protected static string $resource = ShopCustomerGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
