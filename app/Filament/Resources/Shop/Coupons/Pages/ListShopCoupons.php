<?php

namespace App\Filament\Resources\Shop\Coupons\Pages;

use App\Filament\Resources\Shop\Coupons\ShopCouponResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListShopCoupons extends ListRecords
{
    protected static string $resource = ShopCouponResource::class;

    protected function getActions(): array
    {
        return [CreateAction::make()];
    }
}
