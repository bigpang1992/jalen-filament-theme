<?php

namespace App\Filament\Resources\Shop\AfterSales;

use App\Filament\Concerns\HasDemoResourceLabels;
use App\Filament\Resources\Shop\AfterSales\Pages\EditShopAfterSale;
use App\Filament\Resources\Shop\AfterSales\Pages\ListShopAfterSales;
use App\Models\Shop\ShopAfterSale;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use BackedEnum;
use Illuminate\Contracts\Support\Htmlable;

class ShopAfterSaleResource extends Resource
{
    use HasDemoResourceLabels;

    protected static string $demoNavKey = 'shop_after_sales';

    protected static string $demoGroupKey = 'shop';

    protected static string $permissionPrefix = 'shop';

    protected static ?string $model = ShopAfterSale::class;

    protected static ?string $slug = 'shop/after-sales';

    protected static ?int $navigationSort = 6;

    public static function getNavigationIcon(): string | BackedEnum | Htmlable | null
    {
        return Heroicon::OutlinedReceiptRefund;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('number')->label(__('admin.fields.number'))->disabled(),
            Select::make('status')->label(__('admin.fields.status'))->options([
                'pending' => __('admin.fields.after_pending'),
                'approved' => __('admin.fields.after_approved'),
                'returning' => __('admin.fields.after_returning'),
                'completed' => __('admin.fields.after_completed'),
                'rejected' => __('admin.fields.after_rejected'),
                'cancelled' => __('admin.fields.after_cancelled'),
            ])->required(),
            TextInput::make('amount')->label(__('admin.fields.amount'))->numeric(),
            TextInput::make('return_express_company')->label(__('admin.fields.express_company'))->maxLength(80),
            TextInput::make('return_express_no')->label(__('admin.fields.express_no'))->maxLength(80),
            Textarea::make('admin_note')->label(__('admin.fields.notes')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')->label(__('admin.fields.number'))->searchable(),
                TextColumn::make('order.number')->label(__('admin.nav.orders')),
                TextColumn::make('type')->label(__('admin.fields.type')),
                TextColumn::make('status')->label(__('admin.fields.status')),
                TextColumn::make('amount')->label(__('admin.fields.amount')),
                TextColumn::make('reason')->label(__('admin.fields.reason')),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShopAfterSales::route('/'),
            'edit' => EditShopAfterSale::route('/{record}/edit'),
        ];
    }
}
