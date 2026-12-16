<?php

namespace App\Filament\Pages;

use App\Enums\OrderStatus;
use App\Filament\Concerns\GatesDemoDashboard;
use App\Filament\DemoIconAlias;
use App\Filament\Widgets\CustomerGrowthChart;
use App\Filament\Widgets\CustomerSegmentsChart;
use App\Filament\Widgets\FlaggedOrders;
use App\Filament\Widgets\OrdersYearOverYearChart;
use App\Filament\Widgets\OrderValueDistributionChart;
use App\Filament\Widgets\ProductMarginAnalysisChart;
use App\Filament\Widgets\ShopKpisStats;
use App\Filament\Widgets\TopProductsByRevenueChart;
use App\Models\Shop\ProductCategory;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Facades\FilamentIcon;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class ShopDashboard extends BaseDashboard
{
    use BaseDashboard\Concerns\HasFiltersForm;
    use GatesDemoDashboard;

    protected static string $demoGroupKey = 'shop';

    protected static string $routePath = 'shop';

    protected static ?int $navigationSort = -10;

    public function getTitle(): string|Htmlable
    {
        return __('admin.nav.shop_dashboard');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.nav.shop_dashboard');
    }

    public static function getNavigationIcon(): string | BackedEnum | Htmlable | null
    {
        return FilamentIcon::resolve(DemoIconAlias::PAGES_SHOP_DASHBOARD_NAVIGATION) ?? Heroicon::OutlinedShoppingCart;
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->schema([
                        DatePicker::make('startDate')
                            ->label('开始日期')
                            ->maxDate(fn (Get $get) => $get('endDate') ?: now()),
                        DatePicker::make('endDate')
                            ->label('结束日期')
                            ->minDate(fn (Get $get) => $get('startDate') ?: now())
                            ->maxDate(now()),
                        Select::make('orderStatuses')
                            ->label('订单状态')
                            ->options(OrderStatus::class)
                            ->multiple()
                            ->searchable(),
                        Select::make('productCategory')
                            ->label('商品分类')
                            ->options(fn (): array => ProductCategory::pluck('name', 'id')->all())
                            ->searchable(),
                    ])
                    ->columns(['md' => 2, 'xl' => 4])
                    ->columnSpanFull(),
            ]);
    }

    public function getWidgets(): array
    {
        return [
            ShopKpisStats::class,
            OrdersYearOverYearChart::class,
            CustomerGrowthChart::class,
            FlaggedOrders::class,
            TopProductsByRevenueChart::class,
            CustomerSegmentsChart::class,
            OrderValueDistributionChart::class,
            ProductMarginAnalysisChart::class,
        ];
    }
}
