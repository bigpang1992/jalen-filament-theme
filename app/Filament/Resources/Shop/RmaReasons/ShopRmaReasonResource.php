<?php

namespace App\Filament\Resources\Shop\RmaReasons;

use App\Filament\Clusters\Shop\ShopOrdersCluster;
use App\Filament\Concerns\HasDemoResourceLabels;
use App\Filament\Resources\Shop\RmaReasons\Pages\CreateShopRmaReason;
use App\Filament\Resources\Shop\RmaReasons\Pages\EditShopRmaReason;
use App\Filament\Resources\Shop\RmaReasons\Pages\ListShopRmaReasons;
use App\Models\Shop\ShopRmaReason;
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

class ShopRmaReasonResource extends Resource
{
    use HasDemoResourceLabels;

    protected static string $demoNavKey = 'shop_rma_reasons';

    protected static string $demoGroupKey = 'shop';

    protected static string $permissionPrefix = 'shop';

    protected static ?string $model = ShopRmaReason::class;

    protected static ?string $slug = 'shop/rma-reasons';

    protected static ?string $cluster = ShopOrdersCluster::class;

    protected static ?int $navigationSort = 3;

    public static function getNavigationIcon(): string | BackedEnum | Htmlable | null
    {
        return Heroicon::OutlinedChatBubbleLeftRight;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(80),
            TextInput::make('sort')->label(__('admin.fields.sort'))->numeric()->default(0),
            Toggle::make('is_visible')->label(__('admin.fields.is_visible'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable(),
                TextColumn::make('sort')->label(__('admin.fields.sort')),
                IconColumn::make('is_visible')->boolean()->label(__('admin.fields.is_visible')),
            ])
            ->defaultSort('sort')
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShopRmaReasons::route('/'),
            'create' => CreateShopRmaReason::route('/create'),
            'edit' => EditShopRmaReason::route('/{record}/edit'),
        ];
    }
}
