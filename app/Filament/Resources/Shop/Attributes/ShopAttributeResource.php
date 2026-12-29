<?php

namespace App\Filament\Resources\Shop\Attributes;

use App\Filament\Clusters\Shop\ShopCatalogCluster;
use App\Filament\Concerns\HasDemoResourceLabels;
use App\Filament\Resources\Shop\Attributes\Pages\CreateShopAttribute;
use App\Filament\Resources\Shop\Attributes\Pages\EditShopAttribute;
use App\Filament\Resources\Shop\Attributes\Pages\ListShopAttributes;
use App\Models\Shop\ShopAttribute;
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

class ShopAttributeResource extends Resource
{
    use HasDemoResourceLabels;

    protected static string $demoNavKey = 'shop_attributes';

    protected static string $demoGroupKey = 'shop';

    protected static string $permissionPrefix = 'shop';

    protected static ?string $model = ShopAttribute::class;

    protected static ?string $slug = 'shop/attributes';

    protected static ?string $cluster = ShopCatalogCluster::class;

    protected static ?int $navigationSort = 4;

    public static function getNavigationIcon(): string | BackedEnum | Htmlable | null
    {
        return Heroicon::OutlinedQueueList;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(80),
            TextInput::make('sort')->label(__('admin.fields.sort'))->numeric()->default(0),
            Toggle::make('is_visible')->label(__('admin.fields.is_visible'))->default(true),
            Toggle::make('is_filterable')->label(__('admin.fields.is_filterable'))->helperText(__('admin.helpers.is_filterable')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable(),
                TextColumn::make('sort')->label(__('admin.fields.sort')),
                IconColumn::make('is_visible')->boolean()->label(__('admin.fields.is_visible')),
                IconColumn::make('is_filterable')->boolean()->label(__('admin.fields.is_filterable')),
            ])
            ->defaultSort('sort')
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShopAttributes::route('/'),
            'create' => CreateShopAttribute::route('/create'),
            'edit' => EditShopAttribute::route('/{record}/edit'),
        ];
    }
}
