<?php

namespace App\Filament\Resources\Shop\PickupStores\Pages;

use App\Filament\Resources\Shop\PickupStores\ShopPickupStoreResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditShopPickupStore extends EditRecord
{
    protected static string $resource = ShopPickupStoreResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
