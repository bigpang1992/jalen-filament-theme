<?php

namespace App\Filament\Resources\Shop\Orders;

use App\Filament\Clusters\Shop\ShopOrdersCluster;
use App\Filament\Concerns\HasDemoResourceLabels;

use App\Filament\DemoIconAlias;
use App\Filament\Resources\Shop\Orders\Pages\CreateOrder;
use App\Filament\Resources\Shop\Orders\Pages\EditOrder;
use App\Filament\Resources\Shop\Orders\Pages\ListOrders;
use App\Filament\Resources\Shop\Orders\RelationManagers\CommissionsRelationManager;
use App\Filament\Resources\Shop\Orders\RelationManagers\DeliveriesRelationManager;
use App\Filament\Resources\Shop\Orders\RelationManagers\PaymentsRelationManager;
use App\Filament\Resources\Shop\Orders\Schemas\OrderForm;
use App\Filament\Resources\Shop\Orders\Tables\OrdersTable;
use App\Filament\Resources\Shop\Orders\Widgets\OrderStats;
use App\Models\Shop\Order;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Facades\FilamentIcon;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * @extends \Filament\Resources\Resource<Order>
 */
class OrderResource extends Resource
{
    use HasDemoResourceLabels;

    protected static string $demoNavKey = 'orders';

    protected static string $demoGroupKey = 'shop';

    protected static string $permissionPrefix = 'shop';

    protected static ?string $model = Order::class;

    protected static ?string $slug = 'shop/orders';

    protected static ?string $recordTitleAttribute = 'number';

    protected static ?string $cluster = ShopOrdersCluster::class;

    protected static ?int $navigationSort = 1;

    public static function getNavigationIcon(): string | BackedEnum | Htmlable | null
    {
        return FilamentIcon::resolve(DemoIconAlias::RESOURCES_SHOP_ORDERS_NAVIGATION) ?? Heroicon::OutlinedShoppingBag;
    }

    public static function form(Schema $schema): Schema
    {
        return OrderForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OrdersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            PaymentsRelationManager::class,
            DeliveriesRelationManager::class,
            CommissionsRelationManager::class,
        ];
    }

    public static function getWidgets(): array
    {
        return [
            OrderStats::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'create' => CreateOrder::route('/create'),
            'edit' => EditOrder::route('/{record}/edit'),
        ];
    }

    /** @return Builder<Order> */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['number', 'customer.name'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        /** @var Order $record */

        return [
            __('admin.fields.customer') => optional($record->customer)->name,
        ];
    }

    /** @return Builder<Order> */
    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with(['customer']);
    }

    public static function getNavigationBadge(): ?string
    {
        /** @var class-string<Model> $modelClass */
        $modelClass = static::$model;

        // Filament 同请求可能多次重建导航；徽章 count 用 once 短路。
        return once(fn (): string => (string) $modelClass::where('status', 'new')->count());
    }
}
