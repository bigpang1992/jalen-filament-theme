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
        $record = $this->getRecord();
        if (! $record instanceof ShopAfterSale || ! AppModules::hasForum() || ! array_key_exists('order_item_id', $data)) {
            return $data;
        }
        $itemId = filled($data['order_item_id']) ? (int) $data['order_item_id'] : null;
        if ($itemId === null || $itemId === (int) $record->order_item_id) {
            return $data;
        }

        $order = $record->order;
        if (! $order) {
            return $data;
        }

        try {
            $item = ShopAfterSales::findItem($order, $itemId);
        } catch (ValidationException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
            $this->halt();

            return $data;
        }
        if ($item->kind()->isDigital() && $record->type !== AfterSaleType::Refund->value) {
            Notification::make()->title(__('forum_commerce.error_digital_return'))->danger()->send();
            $this->halt();

            return $data;
        }
        $data['amount'] = ShopOrderAllocation::for($order)->refundableOf($item);

        return $data;
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();
        if (! $record instanceof ShopAfterSale) {
            return;
        }
        $record = $record->fresh(['order']);
        if (! $record instanceof ShopAfterSale || ! $record->order) {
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
