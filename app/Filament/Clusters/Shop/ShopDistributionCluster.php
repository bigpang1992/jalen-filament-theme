<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Shop;

use App\Filament\Clusters\AppCluster;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

final class ShopDistributionCluster extends AppCluster
{
    protected static string $appModule = 'shop';

    protected static string $clusterKey = 'shop_distribution';

    protected static ?string $slug = 'shop/cluster-distribution';

    protected static ?int $navigationSort = 6;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShare;

    public static function getNavigationLabel(): string
    {
        return (string) __('distribution.cluster');
    }
}
