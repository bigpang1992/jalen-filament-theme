<?php

namespace App\Filament\Resources\Shop\Freight\Pages;

use App\Filament\Resources\Shop\Freight\ShopFreightResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListShopFreight extends ListRecords
{
    protected static string $resource = ShopFreightResource::class;

    protected function getActions(): array
    {
        return [CreateAction::make()];
    }
}
