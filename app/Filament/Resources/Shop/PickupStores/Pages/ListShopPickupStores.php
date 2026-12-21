<?php

namespace App\Filament\Resources\Shop\PickupStores\Pages;

use App\Filament\Resources\Shop\PickupStores\ShopPickupStoreResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListShopPickupStores extends ListRecords
{
    protected static string $resource = ShopPickupStoreResource::class;

    protected function getActions(): array
    {
        return [CreateAction::make()];
    }
}
