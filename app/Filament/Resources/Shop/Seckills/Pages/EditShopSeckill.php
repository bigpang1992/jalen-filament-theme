<?php

namespace App\Filament\Resources\Shop\Seckills\Pages;

use App\Filament\Resources\Shop\Seckills\ShopSeckillResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditShopSeckill extends EditRecord
{
    protected static string $resource = ShopSeckillResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
