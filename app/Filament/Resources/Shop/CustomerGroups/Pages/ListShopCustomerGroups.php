<?php

namespace App\Filament\Resources\Shop\CustomerGroups\Pages;

use App\Filament\Resources\Shop\CustomerGroups\ShopCustomerGroupResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListShopCustomerGroups extends ListRecords
{
    protected static string $resource = ShopCustomerGroupResource::class;

    protected function getActions(): array
    {
        return [CreateAction::make()];
    }
}
