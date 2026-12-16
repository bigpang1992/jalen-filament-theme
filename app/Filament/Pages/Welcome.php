<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\FeaturesOverview;
use BackedEnum;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Contracts\Support\Htmlable;

/**
 * 兼容收藏夹路径 /welcome；内容与官方 demo Dashboard / 默认仪表盘一致。
 */
class Welcome extends BaseDashboard
{
    protected static string $routePath = 'welcome';

    protected static ?int $navigationSort = -3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static bool $shouldRegisterNavigation = false;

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
        return __('admin.nav.welcome');
    }

    public function getWidgets(): array
    {
        return [
            AccountWidget::class,
            FilamentInfoWidget::class,
            FeaturesOverview::class,
        ];
    }
}
