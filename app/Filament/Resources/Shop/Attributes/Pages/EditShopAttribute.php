<?php

namespace App\Filament\Resources\Shop\Attributes\Pages;

use App\Filament\Resources\Shop\Attributes\ShopAttributeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditShopAttribute extends EditRecord
{
    protected static string $resource = ShopAttributeResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
