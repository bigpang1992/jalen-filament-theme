<?php

namespace App\Filament\Resources\Cms\ProductCategories;

use App\Filament\Concerns\GatesAppModule;
use App\Filament\Resources\Cms\ProductCategories\Pages\ManageProductCategories;
use App\Filament\Support\FrontI18nForm;
use App\Models\Cms\CmsProductCategory;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Str;

/**
 * @extends resource<CmsProductCategory>
 */
class ProductCategoryResource extends Resource
{
    use GatesAppModule;

    protected static string $appModule = 'cms';

    protected static string $appNavKey = 'cms_product_categories';

    protected static string $permissionPrefix = 'cms';

    protected static ?string $model = CmsProductCategory::class;

    protected static ?string $slug = 'cms/product-categories';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 3;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return Heroicon::OutlinedRectangleStack;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')
                ->label(__('admin.fields.title'))
                ->required()
                ->maxLength(120)
                ->live(onBlur: true)
                ->afterStateUpdated(fn (string $operation, $state, Set $set) => $operation === 'create' ? $set('slug', Str::slug((string) $state) ?: 'category') : null),
            TextInput::make('slug')->label(__('admin.fields.slug'))->required()->maxLength(120)->unique(ignoreRecord: true),
            Textarea::make('excerpt')->label(__('admin.fields.description'))->rows(2),
            TextInput::make('sort')->label(__('admin.fields.sort'))->numeric()->default(0),
            Toggle::make('is_visible')->label(__('admin.fields.is_visible'))->default(true),
            FrontI18nForm::section(self::frontI18nSpec()),
        ]);
    }

    /**
     * @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}>
     */
    public static function frontI18nSpec(): array
    {
        return FrontI18nForm::categorySpec();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label(__('admin.fields.title'))->searchable(),
                TextColumn::make('slug')->label(__('admin.fields.slug')),
                TextColumn::make('sort')->label(__('admin.fields.sort'))->sortable(),
                IconColumn::make('is_visible')->label(__('admin.fields.is_visible'))->boolean(),
            ])
            ->defaultSort('sort')
            ->recordActions([
                EditAction::make()
                    ->mutateRecordDataUsing(fn (array $data): array => FrontI18nForm::unpackFill($data, self::frontI18nSpec()))
                    ->mutateFormDataUsing(fn (array $data, $record): array => FrontI18nForm::packSave($data, self::frontI18nSpec(), $record->i18n ?? null)),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageProductCategories::route('/'),
        ];
    }
}
