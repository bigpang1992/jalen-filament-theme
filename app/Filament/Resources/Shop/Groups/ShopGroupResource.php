<?php

namespace App\Filament\Resources\Shop\Groups;

use App\Filament\Clusters\Shop\ShopMarketingCluster;
use App\Filament\Concerns\HasDemoResourceLabels;
use App\Filament\Resources\Shop\Groups\Pages\EditShopGroup;
use App\Filament\Resources\Shop\Groups\Pages\ListShopGroups;
use App\Models\Shop\ShopGroup;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;

class ShopGroupResource extends Resource
{
    use HasDemoResourceLabels;

    protected static string $demoNavKey = 'shop_groups';

    protected static string $demoGroupKey = 'shop';

    protected static string $permissionPrefix = 'shop';

    protected static ?string $model = ShopGroup::class;

    protected static ?string $slug = 'shop/groups';

    protected static ?string $cluster = ShopMarketingCluster::class;

    protected static ?int $navigationSort = 3;

    public static function getNavigationIcon(): string | BackedEnum | Htmlable | null
    {
        return Heroicon::OutlinedUserGroup;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('number')->label(__('admin.fields.number'))->disabled(),
            TextInput::make('need_size')->label(__('admin.fields.group_size'))->numeric(),
            TextInput::make('price')->label(__('admin.fields.price'))->numeric(),
            Select::make('status')->label(__('admin.fields.status'))->options([
                'open' => __('admin.fields.group_open'),
                'success' => __('admin.fields.group_success'),
                'failed' => __('admin.fields.group_failed'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')->label(__('admin.fields.number'))->searchable(),
                TextColumn::make('product.name')->label(__('admin.nav.products')),
                TextColumn::make('need_size')->label(__('admin.fields.group_size')),
                TextColumn::make('price')->label(__('admin.fields.price')),
                TextColumn::make('status')->label(__('admin.fields.status')),
                TextColumn::make('expires_at')->label(__('admin.fields.ends_at'))->dateTime(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShopGroups::route('/'),
            'edit' => EditShopGroup::route('/{record}/edit'),
        ];
    }
}
