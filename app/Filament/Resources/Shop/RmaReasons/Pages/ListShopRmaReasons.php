<?php

namespace App\Filament\Resources\Shop\RmaReasons\Pages;

use App\Filament\Resources\Shop\RmaReasons\ShopRmaReasonResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListShopRmaReasons extends ListRecords
{
    protected static string $resource = ShopRmaReasonResource::class;

    protected function getActions(): array
    {
        return [CreateAction::make()];
    }
}
