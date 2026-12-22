<?php

namespace App\Filament\Resources\Cms\Cases;

use App\Filament\Concerns\GatesAppModule;
use App\Filament\Support\FrontI18nForm;
use App\Filament\Resources\Cms\Cases\Pages\CreateCase;
use App\Filament\Resources\Cms\Cases\Pages\EditCase;
use App\Filament\Resources\Cms\Cases\Pages\ListCases;
use App\Models\Cms\CmsCase;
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
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Str;
use Jalen\FilamentTheme\ImageUpload;
use Jalen\FilamentTheme\Support\AdminUpload;

/**
 * @extends Resource<CmsCase>
 */
class CaseResource extends Resource
{
    use GatesAppModule;

    protected static string $appModule = 'cms';

    protected static string $appNavKey = 'cms_cases';

    protected static string $permissionPrefix = 'cms';

    protected static ?string $model = CmsCase::class;

    protected static ?string $slug = 'cms/cases';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 6;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return Heroicon::OutlinedRectangleGroup;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextInput::make('title')
                    ->label(__('admin.fields.title'))
                    ->required()
                    ->maxLength(180)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (string $operation, $state, Set $set) => $operation === 'create' ? $set('slug', Str::slug((string) $state) ?: 'case') : null),
                TextInput::make('slug')->label(__('admin.fields.slug'))->required()->maxLength(160)->unique(ignoreRecord: true),
                TextInput::make('client')->label(__('admin.cms.client'))->maxLength(120),
                Select::make('status')->label(__('admin.fields.status'))->options([
                    'draft' => __('admin.cms.status_draft'),
                    'published' => __('admin.cms.status_published'),
                ])->required()->default('draft'),
                TextInput::make('sort')->label(__('admin.fields.sort'))->numeric()->default(0),
                DateTimePicker::make('published_at')->label(__('admin.fields.published_at')),
                Textarea::make('excerpt')->label(__('admin.fields.description'))->rows(2)->columnSpanFull(),
                RichEditor::make('body')->label(__('admin.fields.content'))->columnSpanFull(),
                AdminUpload::applyImageLimits(
                    ImageUpload::style(
                        FileUpload::make('cover')->label(__('admin.fields.cover'))->disk('public')->directory('cms/cases')->nullable(),
                        ImageUpload::VARIANT_COVER
                    ),
                    2048
                ),
            ]),
            Section::make(__('admin.sections.seo'))->columns(2)->schema([
                TextInput::make('seo_title')->label(__('admin.fields.seo_title'))->maxLength(80),
                TextInput::make('seo_description')->label(__('admin.fields.seo_description'))->maxLength(180),
            ]),
            FrontI18nForm::section(self::frontI18nSpec()),
        ]);
    }

    /**
     * @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}>
     */
    public static function frontI18nSpec(): array
    {
        return FrontI18nForm::caseSpec();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label(__('admin.fields.title'))->searchable(),
                TextColumn::make('client')->label(__('admin.cms.client')),
                TextColumn::make('status')->label(__('admin.fields.status')),
                TextColumn::make('sort')->label(__('admin.fields.sort'))->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'draft' => __('admin.cms.status_draft'),
                    'published' => __('admin.cms.status_published'),
                ]),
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
            'index' => ListCases::route('/'),
            'create' => CreateCase::route('/create'),
            'edit' => EditCase::route('/{record}/edit'),
        ];
    }
}
