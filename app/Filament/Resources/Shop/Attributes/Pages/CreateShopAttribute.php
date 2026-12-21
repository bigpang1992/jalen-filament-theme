<?php

namespace App\Filament\Resources\Shop\Attributes\Pages;

use App\Filament\Resources\Shop\Attributes\ShopAttributeResource;
use Filament\Resources\Pages\CreateRecord;

class CreateShopAttribute extends CreateRecord
{
    protected static string $resource = ShopAttributeResource::class;
}
