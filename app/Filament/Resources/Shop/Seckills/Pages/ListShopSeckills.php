<?php

namespace App\Filament\Resources\Shop\Seckills\Pages;

use App\Filament\Resources\Shop\Seckills\ShopSeckillResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListShopSeckills extends ListRecords
{
    protected static string $resource = ShopSeckillResource::class;

    protected function getActions(): array
    {
        return [CreateAction::make()];
    }
}
