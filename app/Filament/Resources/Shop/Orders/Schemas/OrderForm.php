<?php

namespace App\Filament\Resources\Shop\Orders\Schemas;

use App\Enums\OrderStatus;
use App\Filament\DemoIconAlias;
use App\Filament\Resources\Shop\Orders\Pages\EditOrder;
use App\Filament\Resources\Shop\Products\ProductResource;
use App\Forms\Components\AddressForm;
use App\Models\Shop\Order;
use App\Models\Shop\Product;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Facades\FilamentIcon;
use Filament\Support\Icons\Heroicon;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Group::make()
                    ->schema([
                        Section::make()
                            ->schema(static::getDetailsComponents())
                            ->columns(2),

                        Section::make(__('admin.sections.order_items'))
                            ->afterHeader([
                                Action::make('reset')
                                    ->label(__('admin.actions.reset'))
                                    ->modalHeading(__('admin.actions.reset_items_confirm'))
                                    ->modalDescription(__('admin.actions.reset_items_description'))
                                    ->requiresConfirmation()
                                    ->hidden(fn (?Order $record): bool => OrderEditGuard::isLocked($record))
                                    ->color('danger')
                                    ->action(fn (Set $set) => $set('items', [])),
                            ])
                            ->schema([
                                static::getItemsRepeater(),
                            ]),
                    ])
                    ->columnSpan(['lg' => fn (?Order $record) => $record === null ? 3 : 2]),

                Section::make()
                    ->schema([
                        TextEntry::make('created_at')
                            ->label(__('admin.fields.ordered_at'))
                            ->state(fn (Order $record): ?string => $record->created_at?->diffForHumans()),

                        TextEntry::make('updated_at')
                            ->label(__('admin.fields.updated_at'))
                            ->state(fn (Order $record): ?string => $record->updated_at?->diffForHumans()),
                    ])
                    ->columnSpan(['lg' => 1])
                    ->hidden(fn (?Order $record) => $record === null),
            ])
            ->columns(3);
    }

    /**
     * @return array<Component>
     */
    public static function getDetailsComponents(): array
    {
        return [
            TextInput::make('number')
                ->label(__('admin.fields.number'))
                ->default('OR-' . random_int(100000, 999999))
                ->disabled()
                ->dehydrated()
                ->required()
                ->maxLength(32)
                ->unique(Order::class, 'number', ignoreRecord: true),

            Select::make('customer_id')
                ->label(__('admin.fields.customer'))
                ->disabled(fn (?Order $record): bool => OrderEditGuard::isLocked($record))
                ->relationship('customer', 'name')
                ->searchable()
                ->required()
                ->createOptionForm([
                    TextInput::make('name')
                        ->label(__('admin.fields.name'))
                        ->required()
                        ->maxLength(255),

                    TextInput::make('email')
                        ->label(__('admin.fields.email'))
                        ->required()
                        ->email()
                        ->maxLength(255)
                        ->unique(),

                    TextInput::make('phone')
                        ->label(__('admin.fields.phone'))
                        ->maxLength(255),
                ])
                ->createOptionAction(function (Action $action) {
                    return $action
                        ->modalHeading(__('admin.actions.create_customer'))
                        ->modalSubmitActionLabel(__('admin.actions.create_customer'))
                        ->modalWidth(Width::Large);
                }),

            ToggleButtons::make('status')
                ->label(__('admin.fields.status'))
                ->inline()
                ->options(fn (?Order $record): string|array => OrderEditGuard::isActive() ? OrderEditGuard::statusOptions($record) : OrderStatus::class)
                ->helperText(fn (): ?string => OrderEditGuard::isActive() ? __('forum_commerce.status_help') : null)
                ->required(),

            AddressForm::make('address')
                ->columnSpan('full'),

            TextInput::make('payment_method')
                ->label(__('admin.fields.payment_method'))
                ->disabled(fn (?Order $record): bool => OrderEditGuard::isLocked($record))
                ->maxLength(40),

            TextInput::make('delivery_type')
                ->label(__('admin.fields.delivery_type'))
                ->maxLength(20),

            TextInput::make('pickup_code')
                ->label(__('admin.fields.pickup_code'))
                ->maxLength(12),

            TextInput::make('express_company')
                ->label(__('admin.fields.express_company'))
                ->maxLength(80),

            TextInput::make('express_no')
                ->label(__('admin.fields.express_no'))
                ->maxLength(80),

            Select::make('invoice_type')
                ->label(__('admin.fields.invoice_type'))
                ->options([
                    'none' => __('admin.fields.invoice_none'),
                    'personal' => __('admin.fields.invoice_personal'),
                    'company' => __('admin.fields.invoice_company'),
                ]),

            TextInput::make('invoice_title')
                ->label(__('admin.fields.invoice_title'))
                ->maxLength(120),

            TextInput::make('invoice_tax_no')
                ->label(__('admin.fields.invoice_tax_no'))
                ->maxLength(40),

            RichEditor::make('notes')
                ->label(__('admin.fields.notes'))
                ->columnSpan('full'),
        ];
    }

    public static function getItemsRepeater(): Repeater
    {
        return Repeater::make('items')
            ->relationship('orderItems')
            ->disabled(fn (?Order $record): bool => OrderEditGuard::isLocked($record))
            ->table([
                TableColumn::make(__('admin.nav.products')),
                TableColumn::make(__('admin.fields.quantity'))
                    ->width(100),
                TableColumn::make(__('admin.fields.unit_price'))
                    ->width(110),
            ])
            ->schema([
                Select::make('product_id')
                    ->label(__('admin.nav.products'))
                    ->options(Product::query()->pluck('name', 'id'))
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn ($state, Set $set) => $set('unit_price', Product::find($state)->price ?? 0))
                    ->distinct()
                    ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                    ->searchable(),

                TextInput::make('qty')
                    ->label(__('admin.fields.quantity'))
                    ->integer()
                    ->minValue(1)
                    ->maxValue(2147483647)
                    ->default(1)
                    ->required(),

                TextInput::make('unit_price')
                    ->label(__('admin.fields.unit_price'))
                    ->disabled()
                    ->dehydrated(fn ($livewire): bool => ! ($livewire instanceof EditOrder && OrderEditGuard::isLocked($livewire->getRecord())))
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(99999999.99)
                    ->required(),
            ])
            ->extraItemActions([
                Action::make('openProduct')
                    ->tooltip(__('admin.actions.open_product'))
                    ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_SHOP_ORDERS_FIELDS_ITEMS_ACTIONS_OPEN_PRODUCT) ?? Heroicon::ArrowTopRightOnSquare)
                    ->url(function (array $arguments, Repeater $component): ?string {
                        $itemData = $component->getItemStateSnapshot($arguments['item']);

                        $product = Product::find($itemData['product_id']);

                        if (! $product) {
                            return null;
                        }

                        return ProductResource::getUrl('edit', ['record' => $product]);
                    }, shouldOpenInNewTab: true)
                    ->hidden(fn (array $arguments, Repeater $component): bool => blank($component->getItemStateSnapshot($arguments['item'])['product_id'])),
            ])
            ->orderColumn('sort')
            ->defaultItems(1)
            ->hiddenLabel()
            ->required();
    }
}
