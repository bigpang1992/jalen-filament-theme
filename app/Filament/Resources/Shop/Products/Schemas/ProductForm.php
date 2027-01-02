<?php

namespace App\Filament\Resources\Shop\Products\Schemas;

use App\Filament\Resources\Shop\Brands\RelationManagers\ProductsRelationManager;
use App\Models\Shop\Product;
use App\Models\Shop\ShopAttribute;
use App\Support\FrontSlug;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Jalen\FilamentTheme\ImageUpload;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Group::make()
                    ->schema([
                        Section::make()
                            ->schema([
                                TextInput::make('name')
                                    ->label(__('admin.fields.name'))
                                    ->required()
                                    ->maxLength(255)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (string $operation, $state, Set $set): void {
                                        if ($operation !== 'create') {
                                            return;
                                        }

                                        $set('slug', FrontSlug::from((string) $state, 'product'));
                                    }),

                                TextInput::make('slug')
                                    ->label(__('admin.fields.slug'))
                                    ->required()
                                    ->maxLength(255)
                                    ->unique(Product::class, 'slug', ignoreRecord: true),

                                RichEditor::make('description')
                                    ->label(__('admin.fields.description'))
                                    ->columnSpan('full'),
                            ])
                            ->columns(2),

                        ProductKindSection::make(),

                        Section::make(__('admin.sections.images'))
                            ->schema([
                                ImageUpload::gallery(
                                    SpatieMediaLibraryFileUpload::make('media')
                                        ->collection('product-images')
                                        ->multiple()
                                        ->maxFiles(5)
                                        ->reorderable()
                                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                        ->maxSize(2048)
                                        ->hiddenLabel(),
                                    5,
                                ),
                            ])
                            ->collapsible(),

                        Section::make(__('admin.sections.pricing'))
                            ->schema([
                                TextInput::make('price')
                                    ->label(__('admin.fields.price'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(99999999.99)
                                    ->rules(['regex:/^\d{1,6}(\.\d{0,2})?$/'])
                                    ->required(),

                                TextInput::make('old_price')
                                    ->label(__('admin.fields.old_price'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(99999999.99)
                                    ->rules(['nullable', 'regex:/^\d{1,6}(\.\d{0,2})?$/']),

                                TextInput::make('member_price')
                                    ->label(__('admin.fields.member_price'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(99999999.99)
                                    ->rules(['nullable', 'regex:/^\d{1,6}(\.\d{0,2})?$/']),

                                TextInput::make('cost')
                                    ->label(__('admin.fields.cost'))
                                    ->helperText(__('admin.helpers.cost_hidden'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(99999999.99)
                                    ->rules(['nullable', 'regex:/^\d{1,6}(\.\d{0,2})?$/'])
                                    ->default(0),
                            ])
                            ->columns(2),
                        Section::make(__('admin.sections.inventory'))
                            ->schema([
                                TextInput::make('sku')
                                    ->label(__('admin.fields.sku'))
                                    ->unique(Product::class, 'sku', ignoreRecord: true)
                                    ->maxLength(255)
                                    ->required(),

                                TextInput::make('barcode')
                                    ->label(__('admin.fields.barcode'))
                                    ->unique(Product::class, 'barcode', ignoreRecord: true)
                                    ->maxLength(255)
                                    ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? $state : null),

                                TextInput::make('qty')
                                    ->label(__('admin.fields.qty'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(18446744073709551615)
                                    ->integer()
                                    ->required(),

                                TextInput::make('security_stock')
                                    ->label(__('admin.fields.security_stock'))
                                    ->helperText(__('admin.helpers.security_stock'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(18446744073709551615)
                                    ->integer()
                                    ->required(),
                            ])
                            ->columns(2),

                        Section::make(__('admin.sections.product_attributes'))
                            ->schema([
                                Repeater::make('productAttributes')
                                    ->relationship()
                                    ->schema([
                                        Select::make('shop_attribute_id')
                                            ->label(__('admin.fields.attribute'))
                                            ->options(fn (): array => ShopAttribute::query()->orderBy('sort')->pluck('name', 'id')->all())
                                            ->required()
                                            ->searchable(),
                                        TextInput::make('value')
                                            ->label(__('admin.fields.value'))
                                            ->required()
                                            ->maxLength(160),
                                    ])
                                    ->columns(2)
                                    ->defaultItems(0)
                                    ->columnSpanFull(),
                            ])
                            ->collapsed(),

                        Section::make(__('admin.sections.group_buy'))
                            ->schema([
                                Toggle::make('group_enabled')
                                    ->label(__('admin.fields.group_enabled')),
                                TextInput::make('group_size')
                                    ->label(__('admin.fields.group_size'))
                                    ->numeric()
                                    ->minValue(2)
                                    ->default(2),
                                TextInput::make('group_price')
                                    ->label(__('admin.fields.group_price'))
                                    ->numeric(),
                            ])
                            ->columns(3),

                        Section::make('分销设置')
                            ->schema([
                                Toggle::make('dist_enabled')
                                    ->label('参与分销分佣')
                                    ->default(true),
                                TextInput::make('dist_rate_override')
                                    ->label('单品分佣封顶 (%)')
                                    ->helperText('留空按系统封顶比例；毛利模式优先读取上方成本价')
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(80)
                                    ->nullable(),
                            ])
                            ->columns(2)
                            ->collapsed(),

                        Section::make(__('admin.sections.shipping'))
                            ->schema([
                                Checkbox::make('backorder')
                                    ->label(__('admin.actions.backorder')),

                                Checkbox::make('requires_shipping')
                                    ->label(__('admin.actions.requires_shipping')),
                            ])
                            ->columns(2),
                    ])
                    ->columnSpan(['lg' => 2]),

                Group::make()
                    ->schema([
                        Section::make(__('admin.sections.status'))
                            ->schema([
                                Toggle::make('is_visible')
                                    ->label(__('admin.fields.is_visible'))
                                    ->helperText(__('admin.helpers.is_visible_product'))
                                    ->default(true),

                                DatePicker::make('published_at')
                                    ->label(__('admin.fields.published_at'))
                                    ->default(now())
                                    ->required(),
                            ]),

                        Section::make(__('admin.sections.associations'))
                            ->schema([
                                Select::make('brand_id')
                                    ->label(__('admin.fields.brand'))
                                    ->relationship('brand', 'name')
                                    ->searchable()
                                    ->hiddenOn(ProductsRelationManager::class),

                                Select::make('productCategories')
                                    ->label(__('admin.fields.product_categories'))
                                    ->relationship('productCategories', 'name')
                                    ->multiple()
                                    ->required(),
                            ]),
                    ])
                    ->columnSpan(['lg' => 1]),
            ])
            ->columns(3);
    }
}
