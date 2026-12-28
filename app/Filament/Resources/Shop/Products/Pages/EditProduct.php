<?php

namespace App\Filament\Resources\Shop\Products\Pages;

use App\Filament\Resources\Shop\Products\ProductResource;
use App\Support\Shop\ShopDigital;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function afterSave(): void
    {
        ShopDigital::syncCodeStock($this->getRecord());
    }

    protected function getActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
