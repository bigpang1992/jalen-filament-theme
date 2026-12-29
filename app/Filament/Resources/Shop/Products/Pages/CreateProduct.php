<?php

namespace App\Filament\Resources\Shop\Products\Pages;

use App\Filament\Resources\Shop\Products\ProductResource;
use App\Models\Shop\Product;
use App\Support\Shop\ShopDigital;
use Filament\Resources\Pages\CreateRecord;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    protected function afterCreate(): void
    {
        $product = $this->getRecord();
        if ($product instanceof Product) {
            ShopDigital::syncCodeStock($product);
        }
    }
}
