<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Shop;

use App\Filament\Clusters\AppCluster;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

final class ShopCustomersCluster extends AppCluster
{
    protected static string $appModule = 'shop';

    protected static ?string $navigationGroupKey = 'members';

    protected static string $clusterKey = 'shop_customers';

    protected static ?string $slug = 'shop/cluster-customers';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;
}
