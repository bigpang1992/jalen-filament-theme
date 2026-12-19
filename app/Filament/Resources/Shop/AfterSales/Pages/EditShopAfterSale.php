<?php

namespace App\Filament\Resources\Shop\AfterSales\Pages;

use App\Filament\Resources\Shop\AfterSales\ShopAfterSaleResource;
use App\Support\ShopCheckout;
use Filament\Resources\Pages\EditRecord;

class EditShopAfterSale extends EditRecord
{
    protected static string $resource = ShopAfterSaleResource::class;

    protected function afterSave(): void
    {
        $record = $this->record;
        if ($record->status === 'approved' && $record->order) {
            ShopCheckout::cancel($record->order, '售后已通过');
        }
    }
}
