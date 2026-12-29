<?php

namespace App\Filament\Resources\Shop\Seckills;

use App\Filament\Clusters\Shop\ShopMarketingCluster;
use App\Filament\Concerns\HasDemoResourceLabels;
use App\Filament\Resources\Shop\Seckills\Pages\CreateShopSeckill;
use App\Filament\Resources\Shop\Seckills\Pages\EditShopSeckill;
use App\Filament\Resources\Shop\Seckills\Pages\ListShopSeckills;
use App\Models\Shop\Product;
use App\Models\Shop\ShopSeckill;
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

class ShopSeckillResource extends Resource
{
    use HasDemoResourceLabels;

    protected static string $demoNavKey = 'shop_seckills';

    protected static string $demoGroupKey = 'shop';

    protected static string $permissionPrefix = 'shop';

    protected static ?string $model = ShopSeckill::class;

    protected static ?string $slug = 'shop/seckills';

    protected static ?string $cluster = ShopMarketingCluster::class;

    protected static ?int $navigationSort = 2;

    public static function getNavigationIcon(): string | BackedEnum | Htmlable | null
    {
        return Heroicon::OutlinedBolt;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('product_id')->label(__('admin.nav.products'))->options(fn (): array => Product::query()->pluck('name', 'id')->all())->searchable()->required(),
            TextInput::make('price')->label(__('admin.fields.price'))->numeric()->required(),
            TextInput::make('qty')->label(__('admin.fields.qty'))->numeric()->required(),
            DateTimePicker::make('starts_at')->label(__('admin.fields.starts_at'))->required(),
            DateTimePicker::make('ends_at')->label(__('admin.fields.ends_at'))->required(),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('product.name')->label(__('admin.nav.products')),
                TextColumn::make('price')->label(__('admin.fields.price')),
                TextColumn::make('qty')->label(__('admin.fields.qty')),
                TextColumn::make('starts_at')->label(__('admin.fields.starts_at'))->dateTime(),
                TextColumn::make('ends_at')->label(__('admin.fields.ends_at'))->dateTime(),
                IconColumn::make('is_active')->boolean()->label(__('admin.fields.is_active')),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShopSeckills::route('/'),
            'create' => CreateShopSeckill::route('/create'),
            'edit' => EditShopSeckill::route('/{record}/edit'),
        ];
    }
}
