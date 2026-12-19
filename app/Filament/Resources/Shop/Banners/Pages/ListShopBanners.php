<?php

namespace App\Filament\Resources\Shop\Banners\Pages;

use App\Filament\Resources\Shop\Banners\ShopBannerResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListShopBanners extends ListRecords
{
    protected static string $resource = ShopBannerResource::class;

    protected function getActions(): array
    {
        return [CreateAction::make()];
    }
}
