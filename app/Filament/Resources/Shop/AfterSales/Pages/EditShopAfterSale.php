<?php

namespace App\Filament\Resources\Shop\AfterSales\Pages;

use App\Enums\Shop\AfterSaleType;
use App\Filament\Resources\Shop\AfterSales\ShopAfterSaleResource;
use App\Models\Shop\ShopAfterSale;
use App\Support\AppModules;
use App\Support\Shop\ShopAfterSales;
use App\Support\Shop\ShopOrderAllocation;
use App\Support\ShopCheckout;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditShopAfterSale extends EditRecord
{
    protected static string $resource = ShopAfterSaleResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var ShopAfterSale $record */
        $record = $this->record;
        if (! AppModules::hasForum() || ! array_key_exists('order_item_id', $data)) {
            return $data;
        }
        $itemId = filled($data['order_item_id']) ? (int) $data['order_item_id'] : null;
        if ($itemId === null || $itemId === (int) $record->order_item_id) {
            return $data;
        }

        try {
            $item = ShopAfterSales::findItem($record->order, $itemId);
        } catch (ValidationException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
            $this->halt();
        }
        if ($item->kind()->isDigital() && $record->type !== AfterSaleType::Refund->value) {
            Notification::make()->title(__('forum_commerce.error_digital_return'))->danger()->send();
            $this->halt();
        }
        $data['amount'] = ShopOrderAllocation::for($record->order)->refundableOf($item);

        return $data;
    }

    protected function afterSave(): void
    {
        $record = $this->record->fresh(['order']);
        if (! $record->order) {
            return;
        }
        $settle = ($record->status === 'approved' && $record->type === 'refund') || $record->status === 'completed';
        if (! $settle) {
            return;
        }

        try {
            ShopCheckout::settleAfterSale($record);
        } catch (ValidationException $e) {
            $record->forceFill(['status' => 'pending'])->save();
            $this->refreshFormData(['status']);
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }
}
