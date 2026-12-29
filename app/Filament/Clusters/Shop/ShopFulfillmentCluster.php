<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Shop;

use App\Filament\Clusters\AppCluster;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

final class ShopFulfillmentCluster extends AppCluster
{
    protected static string $appModule = 'shop';

    protected static string $clusterKey = 'shop_fulfillment';

    protected static ?string $slug = 'shop/cluster-fulfillment';

    protected static ?int $navigationSort = 5;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;
}
