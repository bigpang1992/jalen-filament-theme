<?php

namespace App\Filament\Resources\Shop\Coupons\Pages;

use App\Filament\Resources\Shop\Coupons\ShopCouponResource;
use Filament\Resources\Pages\CreateRecord;

class CreateShopCoupon extends CreateRecord
{
    protected static string $resource = ShopCouponResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['code'] = strtoupper((string) ($data['code'] ?? ''));

        return $data;
    }
}
