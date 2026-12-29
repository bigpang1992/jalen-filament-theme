<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Shop;

use App\Filament\Clusters\AppCluster;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

final class ShopMarketingCluster extends AppCluster
{
    protected static string $appModule = 'shop';

    protected static string $clusterKey = 'shop_marketing';

    protected static ?string $slug = 'shop/cluster-marketing';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;
}
