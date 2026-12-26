<?php

namespace App\Filament\Resources\Cms\Articles;

use App\Filament\Concerns\GatesAppModule;
use App\Filament\Support\FrontI18nForm;
use App\Filament\Resources\Cms\Articles\Pages\CreateArticle;
use App\Filament\Resources\Cms\Articles\Pages\EditArticle;
use App\Filament\Resources\Cms\Articles\Pages\ListArticles;
use App\Models\Cms\CmsArticle;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Str;
use Jalen\FilamentTheme\Ai\Support\AiTextActions;
use Jalen\FilamentTheme\ImageUpload;
use Jalen\FilamentTheme\Support\AdminUpload;

/**
 * @extends Resource<CmsArticle>
 */
class ArticleResource extends Resource
{
    use GatesAppModule;

    protected static string $appModule = 'cms';

    protected static string $appNavKey = 'cms_articles';

    protected static string $permissionPrefix = 'cms';

    protected static ?string $model = CmsArticle::class;

    protected static ?string $slug = 'cms/articles';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 5;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return Heroicon::OutlinedNewspaper;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('cms_article_tabs')
                ->tabs([
                    Tab::make('内容编辑')
                        ->schema([
                            Section::make()->columns(2)->schema([
                                AiTextActions::attach(
                                    TextInput::make('title')
                                        ->label(__('admin.fields.title'))
                                        ->required()
                                        ->maxLength(180)
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(fn (string $operation, $state, Set $set) => $operation === 'create' ? $set('slug', Str::slug((string) $state) ?: 'article') : null),
                                    ['generate', 'rewrite', 'translate'],
                                    ['fieldKind' => 'title'],
                                ),
                                TextInput::make('slug')->label(__('admin.fields.slug'))->required()->maxLength(160)->unique(ignoreRecord: true),
                                TextInput::make('category')->label(__('admin.fields.category'))->maxLength(80),
                                Select::make('status')->label(__('admin.fields.status'))->options([
                                    'draft' => __('admin.cms.status_draft'),
                                    'published' => __('admin.cms.status_published'),
                                ])->required()->default('draft'),
                                Textarea::make('excerpt')->label(__('admin.fields.description'))->rows(2)->columnSpanFull(),
                                AiTextActions::attach(
                                    RichEditor::make('body')->label(__('admin.fields.content'))->columnSpanFull(),
                                    ['generate', 'rewrite', 'translate'],
                                    ['fieldKind' => 'body'],
                                ),
                                AdminUpload::applyImageLimits(
                                    ImageUpload::style(
                                        FileUpload::make('cover')->label(__('admin.fields.cover'))->disk('public')->directory('cms/articles')->nullable(),
                                        ImageUpload::VARIANT_COVER
                                    ),
                                    2048
                                ),
                            ]),
                        ]),
                    Tab::make('发布与 SEO')
                        ->schema([
                            Section::make(__('admin.sections.publish'))->columns(2)->schema([
                                TextInput::make('sort')->label(__('admin.fields.sort'))->numeric()->default(0),
                                DateTimePicker::make('published_at')->label(__('admin.fields.published_at')),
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
                        ]),
                    Tab::make((string) __('admin.sections.i18n'))
                        ->schema([
                            FrontI18nForm::section(self::frontI18nSpec()),
                        ]),
                ])
                ->persistTabInQueryString()
                ->columnSpanFull(),
        ]);
    }

    /**
     * @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}>
     */
    public static function frontI18nSpec(): array
    {
        return FrontI18nForm::articleSpec();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label(__('admin.fields.title'))->searchable(),
                TextColumn::make('category')->label(__('admin.fields.category')),
                TextColumn::make('status')->label(__('admin.fields.status')),
                TextColumn::make('published_at')->label(__('admin.fields.published_at'))->dateTime(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'draft' => __('admin.cms.status_draft'),
                    'published' => __('admin.cms.status_published'),
                ]),
            ])
            ->defaultSort('published_at', 'desc')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListArticles::route('/'),
            'create' => CreateArticle::route('/create'),
            'edit' => EditArticle::route('/{record}/edit'),
        ];
    }
}
