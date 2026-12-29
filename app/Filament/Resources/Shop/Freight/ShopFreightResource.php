<?php

namespace App\Filament\Resources\Shop\Freight;

use App\Filament\Clusters\Shop\ShopFulfillmentCluster;
use App\Filament\Concerns\HasDemoResourceLabels;
use App\Filament\Resources\Shop\Freight\Pages\CreateShopFreight;
use App\Filament\Resources\Shop\Freight\Pages\EditShopFreight;
use App\Filament\Resources\Shop\Freight\Pages\ListShopFreight;
use App\Models\Shop\ShopFreightTemplate;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;

class ShopFreightResource extends Resource
{
    use HasDemoResourceLabels;

    protected static string $demoNavKey = 'shop_freight';

    protected static string $demoGroupKey = 'shop';

    protected static string $permissionPrefix = 'shop';

    protected static ?string $model = ShopFreightTemplate::class;

    protected static ?string $slug = 'shop/freight';

    protected static ?string $cluster = ShopFulfillmentCluster::class;

    protected static ?int $navigationSort = 1;

    public static function getNavigationIcon(): string | BackedEnum | Htmlable | null
    {
        return Heroicon::OutlinedTruck;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required(),
            TextInput::make('fee')->label(__('admin.fields.shipping_price'))->numeric()->required(),
            TextInput::make('free_over')->label(__('admin.fields.free_over'))->numeric()->required(),
            Toggle::make('is_default')->label(__('admin.fields.is_default')),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name')),
                TextColumn::make('fee')->label(__('admin.fields.shipping_price')),
                TextColumn::make('free_over')->label(__('admin.fields.free_over')),
                IconColumn::make('is_default')->boolean()->label(__('admin.fields.is_default')),
                IconColumn::make('is_active')->boolean()->label(__('admin.fields.is_active')),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShopFreight::route('/'),
            'create' => CreateShopFreight::route('/create'),
            'edit' => EditShopFreight::route('/{record}/edit'),
        ];
    }
}
