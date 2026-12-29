<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Shop;

use App\Filament\Clusters\AppCluster;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

final class ShopCatalogCluster extends AppCluster
{
    protected static string $appModule = 'shop';

    protected static string $clusterKey = 'shop_catalog';

    protected static ?string $slug = 'shop/cluster-catalog';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;
}
