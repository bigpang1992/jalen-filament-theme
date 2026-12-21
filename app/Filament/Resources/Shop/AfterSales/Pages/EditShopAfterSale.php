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
        $record = $this->record->fresh(['order']);
        if (! $record->order) {
            return;
        }
        if ($record->status === 'approved' && $record->type === 'refund') {
            ShopCheckout::settleAfterSale($record);
        }
        if ($record->status === 'completed') {
            ShopCheckout::settleAfterSale($record);
        }
    }
}
