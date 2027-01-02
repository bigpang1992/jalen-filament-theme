<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Clusters\Shop\ShopDistributionCluster;
use App\Filament\Widgets\DistributionRegionRankingWidget;
use App\Filament\Widgets\DistributionStatsWidget;
use App\Support\AppModules;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\Foundation\Support\ClusterSubMenuAccess;

final class DistDashboardPage extends Page
{
    protected static ?string $cluster = ShopDistributionCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static ?string $slug = 'shop/distribution/dashboard';

    protected static ?int $navigationSort = 0;

    public static function canAccess(): bool
    {
        $user = FoundationConfig::authUser();

        return AppModules::hasStorefront()
            && $user instanceof AdminUser
            && $user->hasPermission('shop.view')
            && ClusterSubMenuAccess::allows($user, static::class);
    }

    public static function getNavigationLabel(): string
    {
        return '分销总览';
    }

    public function getTitle(): string
    {
        return '分销总览';
    }

    protected function getHeaderWidgets(): array
    {
        return [DistributionStatsWidget::class];
    }

    protected function getFooterWidgets(): array
    {
        return [DistributionRegionRankingWidget::class];
    }
}
