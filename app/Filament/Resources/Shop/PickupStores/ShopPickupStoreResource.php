<?php

namespace App\Filament\Resources\Shop\PickupStores;

use App\Filament\Clusters\Shop\ShopFulfillmentCluster;
use App\Filament\Concerns\HasDemoResourceLabels;
use App\Filament\Resources\Shop\PickupStores\Pages\CreateShopPickupStore;
use App\Filament\Resources\Shop\PickupStores\Pages\EditShopPickupStore;
use App\Filament\Resources\Shop\PickupStores\Pages\ListShopPickupStores;
use App\Models\Shop\ShopPickupStore;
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

class ShopPickupStoreResource extends Resource
{
    use HasDemoResourceLabels;

    protected static string $demoNavKey = 'shop_pickup_stores';

    protected static string $demoGroupKey = 'shop';

    protected static string $permissionPrefix = 'shop';

    protected static ?string $model = ShopPickupStore::class;

    protected static ?string $slug = 'shop/pickup-stores';

    protected static ?string $cluster = ShopFulfillmentCluster::class;

    protected static ?int $navigationSort = 2;

    public static function getNavigationIcon(): string | BackedEnum | Htmlable | null
    {
        return Heroicon::OutlinedBuildingStorefront;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(80),
            TextInput::make('city')->label(__('admin.fields.city'))->required()->maxLength(80),
            TextInput::make('address')->label(__('admin.fields.address'))->required()->maxLength(160),
            TextInput::make('phone')->label(__('admin.fields.phone'))->required()->maxLength(40),
            TextInput::make('hours')->label(__('admin.fields.business_hours'))->maxLength(80),
            TextInput::make('sort')->label(__('admin.fields.sort'))->numeric()->default(0),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable(),
                TextColumn::make('city')->label(__('admin.fields.city')),
                TextColumn::make('address')->label(__('admin.fields.address')),
                TextColumn::make('phone')->label(__('admin.fields.phone')),
                TextColumn::make('hours')->label(__('admin.fields.business_hours')),
                IconColumn::make('is_active')->boolean()->label(__('admin.fields.is_active')),
            ])
            ->defaultSort('sort')
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShopPickupStores::route('/'),
            'create' => CreateShopPickupStore::route('/create'),
            'edit' => EditShopPickupStore::route('/{record}/edit'),
        ];
    }
}
