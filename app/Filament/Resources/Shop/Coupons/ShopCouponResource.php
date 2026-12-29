<?php

namespace App\Filament\Resources\Shop\Coupons;

use App\Filament\Clusters\Shop\ShopMarketingCluster;
use App\Filament\Concerns\HasDemoResourceLabels;
use App\Filament\Resources\Shop\Coupons\Pages\CreateShopCoupon;
use App\Filament\Resources\Shop\Coupons\Pages\EditShopCoupon;
use App\Filament\Resources\Shop\Coupons\Pages\ListShopCoupons;
use App\Models\Shop\ShopCoupon;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;

class ShopCouponResource extends Resource
{
    use HasDemoResourceLabels;

    protected static string $demoNavKey = 'shop_coupons';

    protected static string $demoGroupKey = 'shop';

    protected static string $permissionPrefix = 'shop';

    protected static ?string $model = ShopCoupon::class;

    protected static ?string $slug = 'shop/coupons';

    protected static ?string $cluster = ShopMarketingCluster::class;

    protected static ?int $navigationSort = 1;

    public static function getNavigationIcon(): string | BackedEnum | Htmlable | null
    {
        return Heroicon::OutlinedTicket;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label(__('admin.fields.code'))->required()->maxLength(40),
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(80),
            Select::make('type')->label(__('admin.fields.type'))->options([
                'fixed' => __('admin.fields.coupon_fixed'),
                'percent' => __('admin.fields.coupon_percent'),
            ])->required(),
            TextInput::make('value')->label(__('admin.fields.value'))->numeric()->required(),
            TextInput::make('min_amount')->label(__('admin.fields.min_amount'))->numeric()->default(0),
            TextInput::make('total')->label(__('admin.fields.total_limit'))->numeric()->default(0),
            TextInput::make('per_customer')->label(__('admin.fields.per_customer'))->numeric()->default(1),
            DateTimePicker::make('starts_at')->label(__('admin.fields.starts_at')),
            DateTimePicker::make('ends_at')->label(__('admin.fields.ends_at')),
            Toggle::make('is_register_gift')->label(__('admin.fields.is_register_gift')),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label(__('admin.fields.code'))->searchable(),
                TextColumn::make('name')->label(__('admin.fields.name')),
                TextColumn::make('type')->label(__('admin.fields.type')),
                TextColumn::make('value')->label(__('admin.fields.value')),
                TextColumn::make('claimed')->label(__('admin.fields.claimed')),
                IconColumn::make('is_register_gift')->boolean()->label(__('admin.fields.is_register_gift')),
                IconColumn::make('is_active')->boolean()->label(__('admin.fields.is_active')),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShopCoupons::route('/'),
            'create' => CreateShopCoupon::route('/create'),
            'edit' => EditShopCoupon::route('/{record}/edit'),
        ];
    }
}
