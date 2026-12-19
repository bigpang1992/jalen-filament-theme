<?php

namespace App\Filament\Resources\Landing\Pages;

use App\Filament\Concerns\GatesAppModule;
use App\Filament\Support\FrontI18nForm;
use App\Filament\Resources\Landing\Pages\Pages\CreateLandingPage;
use App\Filament\Resources\Landing\Pages\Pages\EditLandingPage;
use App\Filament\Resources\Landing\Pages\Pages\ListLandingPages;
use App\Models\Landing\LandingPage;
use App\Support\FrontTemplates;
use App\Support\SiteRuntime;
use BackedEnum;
use Filament\Forms\Components\Repeater;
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

/**
 * @extends Resource<LandingPage>
 */
class LandingPageResource extends Resource
{
    use GatesAppModule;

    protected static string $appModule = 'landing';

    protected static string $appNavKey = 'landing_pages';

    protected static string $permissionPrefix = 'landing';

    protected static ?string $model = LandingPage::class;

    protected static ?string $slug = 'landing/pages';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 1;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return Heroicon::OutlinedRocketLaunch;
    }

    public static function form(Schema $schema): Schema
    {
        $skins = [];
        foreach (FrontTemplates::all() as $template) {
            $skins[$template['slug']] = $template['title'];
        }

        return $schema->components([
            Section::make()->columns(2)->schema([
                TextInput::make('title')
                    ->label(__('admin.fields.title'))
                    ->required()
                    ->maxLength(180)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (string $operation, $state, Set $set) => $operation === 'create' ? $set('slug', Str::slug((string) $state) ?: 'landing') : null),
                TextInput::make('slug')->label(__('admin.fields.slug'))->required()->maxLength(160)->unique(ignoreRecord: true),
                Select::make('skin')->label(__('admin.landing.skin'))->options($skins)->searchable(),
                Select::make('status')->label(__('admin.fields.status'))->options([
                    'draft' => __('admin.cms.status_draft'),
                    'published' => __('admin.cms.status_published'),
                ])->required()->default('draft'),
                Toggle::make('is_home')->label(__('admin.landing.is_home'))->helperText(__('admin.landing.is_home_help')),
            ]),
            Section::make(__('admin.landing.hero'))->columns(2)->schema([
                TextInput::make('blocks.hero.kicker')->label(__('admin.landing.kicker'))->maxLength(80),
                TextInput::make('blocks.hero.headline')->label(__('admin.landing.headline'))->maxLength(180),
                Textarea::make('blocks.hero.lead')->label(__('admin.landing.lead'))->rows(3)->columnSpanFull(),
                TextInput::make('blocks.hero.cta_primary')->label(__('admin.landing.cta_primary'))->maxLength(40),
                TextInput::make('blocks.hero.cta_secondary')->label(__('admin.landing.cta_secondary'))->maxLength(40),
            ]),
            Section::make(__('admin.landing.features'))->schema([
                TextInput::make('blocks.features_title')->label(__('admin.fields.title'))->maxLength(120),
                Repeater::make('blocks.features')
                    ->label(__('admin.landing.features'))
                    ->schema([
                        TextInput::make('title')->label(__('admin.fields.title'))->required()->maxLength(80),
                        Textarea::make('text')->label(__('admin.fields.description'))->rows(2),
                    ])
                    ->defaultItems(3)
                    ->columns(2),
            ]),
            Section::make(__('admin.landing.form'))->columns(2)->schema([
                Toggle::make('blocks.form.enabled')->label(__('admin.landing.form_enabled'))->default(true),
                TextInput::make('blocks.form.title')->label(__('admin.landing.form_title'))->maxLength(80),
                TextInput::make('blocks.cta.band')->label(__('admin.landing.cta_band'))->maxLength(160)->columnSpanFull(),
                TextInput::make('blocks.cta.button')->label(__('admin.landing.cta_button'))->maxLength(40),
            ]),
            Section::make(__('admin.sections.seo'))->columns(2)->schema([
                TextInput::make('seo_title')->label(__('admin.fields.seo_title'))->maxLength(80),
                TextInput::make('seo_description')->label(__('admin.fields.seo_description'))->maxLength(180),
            ]),
            FrontI18nForm::jsonSection(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label(__('admin.fields.title'))->searchable(),
                TextColumn::make('slug')->label(__('admin.fields.slug')),
                TextColumn::make('skin')->label(__('admin.landing.skin')),
                TextColumn::make('status')->label(__('admin.fields.status')),
                IconColumn::make('is_home')->label(__('admin.landing.is_home'))->boolean(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'draft' => __('admin.cms.status_draft'),
                    'published' => __('admin.cms.status_published'),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLandingPages::route('/'),
            'create' => CreateLandingPage::route('/create'),
            'edit' => EditLandingPage::route('/{record}/edit'),
        ];
    }

    public static function syncHomeFlag(LandingPage $page): void
    {
        if (! $page->is_home) {
            return;
        }

        LandingPage::query()->where('id', '!=', $page->id)->update(['is_home' => false]);
        SiteRuntime::setLandingHome((int) $page->id);
    }
}
