<?php

namespace App\Filament\Resources\Cms\Products;

use App\Filament\Concerns\GatesAppModule;
use App\Filament\Resources\Cms\Products\Pages\CreateCmsProduct;
use App\Filament\Resources\Cms\Products\Pages\EditCmsProduct;
use App\Filament\Resources\Cms\Products\Pages\ListCmsProducts;
use App\Filament\Support\FrontI18nForm;
use App\Models\Cms\CmsProduct;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Str;
use Jalen\FilamentTheme\Ai\Support\AiTextActions;
use Jalen\FilamentTheme\ImageUpload;
use Jalen\FilamentTheme\Support\AdminUpload;

/**
 * @extends resource<CmsProduct>
 */
class CmsProductResource extends Resource
{
    use GatesAppModule;

    protected static string $appModule = 'cms';

    protected static string $appNavKey = 'cms_products';

    protected static string $permissionPrefix = 'cms';

    protected static ?string $model = CmsProduct::class;

    protected static ?string $slug = 'cms/products';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 4;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return Heroicon::OutlinedCube;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                AiTextActions::attach(
                    TextInput::make('title')
                        ->label(__('admin.fields.title'))
                        ->required()
                        ->maxLength(180)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (string $operation, $state, Set $set) => $operation === 'create' ? $set('slug', Str::slug((string) $state) ?: 'product') : null),
                    ['generate', 'rewrite', 'translate'],
                    ['fieldKind' => 'title'],
                ),
                TextInput::make('slug')->label(__('admin.fields.slug'))->required()->maxLength(160)->unique(ignoreRecord: true),
                Select::make('category_id')
                    ->label(__('admin.fields.category'))
                    ->relationship('category', 'title')
                    ->searchable()
                    ->preload()
                    ->nullable(),
                Select::make('status')->label(__('admin.fields.status'))->options([
                    'draft' => __('admin.cms.status_draft'),
                    'published' => __('admin.cms.status_published'),
                ])->required()->default('draft'),
                TextInput::make('sort')->label(__('admin.fields.sort'))->numeric()->default(0),
                DateTimePicker::make('published_at')->label(__('admin.fields.published_at')),
                Toggle::make('is_featured')->label(__('admin.cms.is_featured'))->default(false),
                Textarea::make('excerpt')->label(__('admin.fields.description'))->rows(2)->columnSpanFull(),
                Textarea::make('specs')->label(__('admin.cms.specs'))->helperText(__('admin.cms.specs_help'))->rows(4)->columnSpanFull(),
                AiTextActions::attach(
                    RichEditor::make('body')->label(__('admin.fields.content'))->columnSpanFull(),
                    ['generate', 'rewrite', 'translate'],
                    ['fieldKind' => 'body'],
                ),
                AdminUpload::applyImageLimits(
                    ImageUpload::style(
                        FileUpload::make('cover')->label(__('admin.fields.cover'))->disk('public')->directory('cms/products')->nullable(),
                        ImageUpload::VARIANT_COVER
                    ),
                    2048
                ),
                AdminUpload::applyImageLimits(
                    ImageUpload::gallery(
                        FileUpload::make('gallery')->label(__('admin.cms.gallery'))->disk('public')->directory('cms/products/gallery')->nullable(),
                        8
                    ),
                    2048
                ),
            ]),
            Section::make(__('admin.sections.seo'))->columns(2)->schema([
                AiTextActions::attach(
                    TextInput::make('seo_title')->label(__('admin.fields.seo_title'))->maxLength(80),
                    ['seo', 'rewrite', 'translate'],
                    [
                        'titleField' => 'title',
                        'contentField' => 'body',
                        'seoTitleField' => 'seo_title',
                        'seoDescriptionField' => 'seo_description',
                    ],
                ),
                AiTextActions::attach(
                    TextInput::make('seo_description')->label(__('admin.fields.seo_description'))->maxLength(180),
                    ['rewrite', 'translate'],
                    ['fieldKind' => 'seo'],
                ),
            ]),
            FrontI18nForm::section(self::frontI18nSpec()),
        ]);
    }

    /**
     * @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}>
     */
    public static function frontI18nSpec(): array
    {
        return FrontI18nForm::productSpec();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label(__('admin.fields.title'))->searchable(),
                TextColumn::make('category.title')->label(__('admin.fields.category')),
                TextColumn::make('status')
                    ->label(__('admin.fields.status'))
                    ->formatStateUsing(fn (string $state): string => $state === 'published'
                        ? (string) __('admin.cms.status_published')
                        : (string) __('admin.cms.status_draft')),
                IconColumn::make('is_featured')->label(__('admin.cms.is_featured'))->boolean(),
                TextColumn::make('sort')->label(__('admin.fields.sort'))->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'draft' => __('admin.cms.status_draft'),
                    'published' => __('admin.cms.status_published'),
                ]),
                SelectFilter::make('category_id')->label(__('admin.fields.category'))->relationship('category', 'title'),
            ])
            ->defaultSort('sort')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCmsProducts::route('/'),
            'create' => CreateCmsProduct::route('/create'),
            'edit' => EditCmsProduct::route('/{record}/edit'),
        ];
    }
}
