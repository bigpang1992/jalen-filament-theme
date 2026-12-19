<?php

namespace App\Filament\Resources\Shop\Banners\Pages;

use App\Filament\Resources\Shop\Banners\ShopBannerResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditShopBanner extends EditRecord
{
    protected static string $resource = ShopBannerResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
