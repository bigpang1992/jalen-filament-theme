<?php

namespace App\Filament\Resources\Shop\Attributes\Pages;

use App\Filament\Resources\Shop\Attributes\ShopAttributeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListShopAttributes extends ListRecords
{
    protected static string $resource = ShopAttributeResource::class;

    protected function getActions(): array
    {
        return [CreateAction::make()];
    }
}
