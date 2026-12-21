<?php

namespace App\Filament\Resources\Shop\RmaReasons\Pages;

use App\Filament\Resources\Shop\RmaReasons\ShopRmaReasonResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditShopRmaReason extends EditRecord
{
    protected static string $resource = ShopRmaReasonResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
