<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\FeaturesOverview;
use App\Filament\Widgets\ForumStats;
use App\Filament\Widgets\FrontDeskStats;
use App\Filament\Widgets\RecentDrafts;
use App\Support\DemoModules;
use App\Support\SiteKind;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Contracts\Support\Htmlable;

/**
 * 默认首页：对齐 filamentphp/demo 5.x Dashboard（Account + FilamentInfo + FeaturesOverview）。
 */
class Dashboard extends BaseDashboard
{
    protected static ?int $navigationSort = -2;

    public function getTitle(): string|Htmlable
    {
        return __('admin.nav.welcome');
    }

    public function getHeading(): string|Htmlable|null
    {
        return __('admin.nav.welcome_heading');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.nav.dashboard');
    }

    public function mount(): void
    {
        if (SiteKind::is(SiteKind::SHOP) && ShopDashboard::canAccess()) {
            $this->redirect(ShopDashboard::getUrl());
        }
    }

    public function getWidgets(): array
    {
        return [
            AccountWidget::class,
            FilamentInfoWidget::class,
            ...(SiteKind::is(SiteKind::FORUM_SHOP) ? [ForumStats::class] : []),
            FrontDeskStats::class,
            RecentDrafts::class,
            ...(DemoModules::enabled() ? [FeaturesOverview::class] : []),
        ];
    }
}
