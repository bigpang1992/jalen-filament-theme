<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Shop;

use App\Filament\Clusters\AppCluster;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

final class ShopOrdersCluster extends AppCluster
{
    protected static string $appModule = 'shop';

    protected static string $clusterKey = 'shop_orders';

    protected static ?string $slug = 'shop/cluster-orders';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;
}
