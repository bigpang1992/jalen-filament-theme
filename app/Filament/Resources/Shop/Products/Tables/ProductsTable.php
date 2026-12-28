<?php

namespace App\Filament\Resources\Shop\Products\Tables;

use App\Filament\DemoIconAlias;
use App\Models\Shop\Product;
use App\Support\AppModules;
use App\Support\Shop\ShopDigital;
use App\Support\ShopMoney;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\Width;
use Filament\Support\Facades\FilamentIcon;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\QueryBuilder;
use Filament\Tables\Filters\QueryBuilder\Constraints\BooleanConstraint;
use Filament\Tables\Filters\QueryBuilder\Constraints\DateConstraint;
use Filament\Tables\Filters\QueryBuilder\Constraints\NumberConstraint;
use Filament\Tables\Filters\QueryBuilder\Constraints\TextConstraint;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                SpatieMediaLibraryImageColumn::make('image')
                    ->label(__('admin.fields.image'))
                    ->collection('product-images')
                    ->conversion('thumb')
                    ->alt(fn (Product $record): string => $record->name),

                TextColumn::make('name')
                    ->label(__('admin.fields.name'))
                    ->searchable()
                    ->sortable()
                    ->weight(FontWeight::Medium),

                TextColumn::make('product_kind')
                    ->label(__('admin.forum.product_kind'))
                    ->badge()
                    ->formatStateUsing(fn (Product $record): string => ShopDigital::kindOf($record)->getLabel())
                    ->visible(fn (): bool => AppModules::hasForum()),

                TextColumn::make('brand.name')
                    ->label(__('admin.fields.brand'))
                    ->searchable()
                    ->sortable()
                    ->toggleable(),

                IconColumn::make('is_visible')
                    ->label(__('admin.fields.is_visible'))
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('price')
                    ->label(__('admin.fields.price'))
                    ->money(ShopMoney::code())
                    ->alignEnd()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('sku')
                    ->label(__('admin.fields.sku_short'))
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->toggleable(),

                TextColumn::make('qty')
                    ->label(__('admin.fields.qty'))
                    ->numeric()
                    ->alignEnd()
                    ->searchable()
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('security_stock')
                    ->label(__('admin.fields.security_stock'))
                    ->numeric()
                    ->alignEnd()
                    ->searchable()
                    ->sortable()
                    ->toggleable()
                    ->toggledHiddenByDefault(),

                TextColumn::make('published_at')
                    ->label(__('admin.fields.published_at'))
                    ->date()
                    ->sortable()
                    ->toggleable()
                    ->toggledHiddenByDefault(),
            ])
            ->filters([
                QueryBuilder::make()
                    ->constraints([
                        TextConstraint::make('name')
                            ->label(__('admin.fields.name')),
                        TextConstraint::make('slug')
                            ->label(__('admin.fields.slug')),
                        TextConstraint::make('sku')
                            ->label(__('admin.fields.sku')),
                        TextConstraint::make('barcode')
                            ->label(__('admin.fields.barcode')),
                        TextConstraint::make('description')
                            ->label(__('admin.fields.description')),
                        NumberConstraint::make('old_price')
                            ->label(__('admin.fields.old_price'))
                            ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_SHOP_PRODUCTS_FIELDS_OLD_PRICE) ?? Heroicon::CurrencyDollar),
                        NumberConstraint::make('price')
                            ->label(__('admin.fields.price'))
                            ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_SHOP_PRODUCTS_FIELDS_PRICE) ?? Heroicon::CurrencyDollar),
                        NumberConstraint::make('cost')
                            ->label(__('admin.fields.cost'))
                            ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_SHOP_PRODUCTS_FIELDS_COST) ?? Heroicon::CurrencyDollar),
                        NumberConstraint::make('qty')
                            ->label(__('admin.fields.qty')),
                        NumberConstraint::make('security_stock')
                            ->label(__('admin.fields.security_stock')),
                        BooleanConstraint::make('is_visible')
                            ->label(__('admin.fields.is_visible')),
                        BooleanConstraint::make('featured')
                            ->label(__('admin.fields.featured')),
                        BooleanConstraint::make('backorder')
                            ->label(__('admin.actions.backorder')),
                        BooleanConstraint::make('requires_shipping')
                            ->label(__('admin.actions.requires_shipping'))
                            ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_SHOP_PRODUCTS_FIELDS_REQUIRES_SHIPPING) ?? Heroicon::Truck),
                        DateConstraint::make('published_at')
                            ->label(__('admin.fields.published_at')),
                    ])
                    ->constraintPickerColumns(2),
            ], layout: FiltersLayout::AboveContentCollapsible)
            ->defaultSort('name')
            ->deferFilters()
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('toggle_visibility')
                        ->icon(fn (Product $record): string | BackedEnum | Htmlable => $record->is_visible
                            ? (FilamentIcon::resolve(DemoIconAlias::RESOURCES_SHOP_PRODUCTS_ACTIONS_HIDE) ?? Heroicon::EyeSlash)
                            : (FilamentIcon::resolve(DemoIconAlias::RESOURCES_SHOP_PRODUCTS_ACTIONS_SHOW) ?? Heroicon::Eye))
                        ->label(fn (Product $record): string => $record->is_visible
                            ? __('admin.actions.hide')
                            : __('admin.actions.show'))
                        ->color('gray')
                        ->action(fn (Product $record) => $record->update(['is_visible' => ! $record->is_visible])),
                    Action::make('adjust_price')
                        ->label(__('admin.actions.adjust_price'))
                        ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_SHOP_PRODUCTS_ACTIONS_ADJUST_PRICE) ?? Heroicon::CurrencyDollar)
                        ->color('warning')
                        ->modalWidth(Width::Medium)
                        ->modalSubmitActionLabel(__('admin.actions.save'))
                        ->modalIcon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_SHOP_PRODUCTS_MODALS_ADJUST_PRICE) ?? Heroicon::CurrencyDollar)
                        ->modalIconColor('warning')
                        ->fillForm(fn (Product $record): array => [
                            'price' => $record->price,
                            'old_price' => $record->old_price,
                        ])
                        ->schema([
                            TextInput::make('price')
                                ->label(__('admin.fields.price'))
                                ->numeric()
                                ->prefix('$')
                                ->minValue(0)
                                ->maxValue(99999999.99)
                                ->required(),
                            TextInput::make('old_price')
                                ->label(__('admin.fields.old_price'))
                                ->numeric()
                                ->prefix('$')
                                ->minValue(0)
                                ->maxValue(99999999.99),
                        ])
                        ->action(fn (Product $record, array $data) => $record->update($data)),
                    Action::make('adjust_stock')
                        ->label(__('admin.actions.adjust_stock'))
                        ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_SHOP_PRODUCTS_ACTIONS_ADJUST_STOCK) ?? Heroicon::CubeTransparent)
                        ->color('info')
                        ->modalWidth(Width::Medium)
                        ->modalSubmitActionLabel(__('admin.actions.save'))
                        ->fillForm(fn (Product $record): array => [
                            'qty' => $record->qty,
                        ])
                        ->schema([
                            TextInput::make('qty')
                                ->label(__('admin.fields.qty'))
                                ->integer()
                                ->required(),
                        ])
                        ->action(fn (Product $record, array $data) => $record->update($data)),
                    DeleteAction::make()
                        ->action(function (): void {
                            Notification::make()
                                ->title(__('admin.notifications.demo_keep'))
                                ->warning()
                                ->send();
                        }),
                ]),
            ])
            ->groupedBulkActions([
                BulkAction::make('toggle_visibility')
                    ->label(__('admin.actions.toggle_visibility'))
                    ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_SHOP_PRODUCTS_ACTIONS_BULK_TOGGLE_VISIBILITY) ?? Heroicon::Eye)
                    ->color('gray')
                    ->schema([
                        ToggleButtons::make('is_visible')
                            ->label(__('admin.fields.is_visible'))
                            ->options([
                                '1' => __('admin.actions.visible'),
                                '0' => __('admin.actions.hidden'),
                            ])
                            ->inline()
                            ->required(),
                    ])
                    ->action(function (Collection $records, array $data): void {
                        $records->each(fn (Product $record) => $record->update(['is_visible' => (bool) $data['is_visible']]));
                    })
                    ->deselectRecordsAfterCompletion(),
                DeleteBulkAction::make()
                    ->action(function (): void {
                        Notification::make()
                            ->title(__('admin.notifications.demo_keep'))
                            ->warning()
                            ->send();
                    }),
            ]);
    }
}
