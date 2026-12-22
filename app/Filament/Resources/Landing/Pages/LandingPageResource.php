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
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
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
use Jalen\FilamentTheme\Ai\Support\AiTextActions;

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
                AiTextActions::attach(
                    TextInput::make('title')
                        ->label(__('admin.fields.title'))
                        ->required()
                        ->maxLength(180)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (string $operation, $state, Set $set) => $operation === 'create' ? $set('slug', Str::slug((string) $state) ?: 'landing') : null),
                    ['generate', 'rewrite', 'translate'],
                    ['fieldKind' => 'title'],
                ),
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
                AiTextActions::attach(
                    TextInput::make('blocks.hero.headline')->label(__('admin.landing.headline'))->maxLength(180),
                    ['generate', 'rewrite', 'translate'],
                    ['fieldKind' => 'title'],
                ),
                AiTextActions::attach(
                    Textarea::make('blocks.hero.lead')->label(__('admin.landing.lead'))->rows(3)->columnSpanFull(),
                    ['generate', 'rewrite', 'translate'],
                    ['fieldKind' => 'body'],
                ),
                TextInput::make('blocks.hero.cta_primary')->label(__('admin.landing.cta_primary'))->maxLength(40),
                TextInput::make('blocks.hero.cta_secondary')->label(__('admin.landing.cta_secondary'))->maxLength(40),
                TextInput::make('blocks.hero.image')->label(__('admin.landing.hero_image'))->maxLength(180)->helperText(__('admin.landing.media_path_help')),
                TextInput::make('blocks.hero.video')->label(__('admin.landing.hero_video'))->maxLength(180),
            ]),
            Section::make(__('admin.landing.stats'))->schema([
                Repeater::make('blocks.stats')
                    ->label(__('admin.landing.stats'))
                    ->schema([
                        TextInput::make('value')->label(__('admin.landing.stat_value'))->maxLength(40),
                        TextInput::make('label')->label(__('admin.landing.stat_label'))->maxLength(80),
                    ])
                    ->columns(2)
                    ->defaultItems(0),
            ]),
            Section::make(__('admin.landing.features'))->schema([
                TextInput::make('blocks.features_title')->label(__('admin.fields.title'))->maxLength(120),
                Repeater::make('blocks.features')
                    ->label(__('admin.landing.features'))
                    ->schema([
                        TextInput::make('title')->label(__('admin.fields.title'))->required()->maxLength(80),
                        Textarea::make('text')->label(__('admin.fields.description'))->rows(2),
                        TextInput::make('image')->label(__('admin.landing.item_image'))->maxLength(180),
                    ])
                    ->defaultItems(3)
                    ->columns(2),
            ]),
            Section::make(__('admin.landing.process'))->schema([
                TextInput::make('blocks.process_title')->label(__('admin.fields.title'))->maxLength(120),
                Repeater::make('blocks.process')
                    ->label(__('admin.landing.process'))
                    ->schema([
                        TextInput::make('title')->label(__('admin.fields.title'))->maxLength(80),
                        Textarea::make('text')->label(__('admin.fields.description'))->rows(2),
                    ])
                    ->columns(2)
                    ->defaultItems(0),
            ]),
            Section::make(__('admin.landing.gallery'))->schema([
                TextInput::make('blocks.gallery_title')->label(__('admin.fields.title'))->maxLength(120),
                Repeater::make('blocks.gallery')
                    ->label(__('admin.landing.gallery'))
                    ->schema([
                        TextInput::make('image')->label(__('admin.landing.item_image'))->maxLength(180),
                        TextInput::make('caption')->label(__('admin.landing.caption'))->maxLength(120),
                    ])
                    ->columns(2)
                    ->defaultItems(0),
            ]),
            Section::make(__('admin.landing.cases'))->schema([
                TextInput::make('blocks.cases_title')->label(__('admin.fields.title'))->maxLength(120),
                Repeater::make('blocks.cases')
                    ->label(__('admin.landing.cases'))
                    ->schema([
                        TextInput::make('title')->label(__('admin.fields.title'))->maxLength(80),
                        Textarea::make('text')->label(__('admin.fields.description'))->rows(2),
                        TextInput::make('name')->label(__('admin.fields.name'))->maxLength(80),
                        TextInput::make('role')->label(__('admin.landing.role'))->maxLength(80),
                        TextInput::make('image')->label(__('admin.landing.item_image'))->maxLength(180),
                    ])
                    ->columns(2)
                    ->defaultItems(0),
            ]),
            Section::make(__('admin.landing.faq'))->schema([
                TextInput::make('blocks.faq_title')->label(__('admin.fields.title'))->maxLength(120),
                Repeater::make('blocks.faq')
                    ->label(__('admin.landing.faq'))
                    ->schema([
                        TextInput::make('q')->label(__('admin.landing.faq_q'))->maxLength(160),
                        Textarea::make('a')->label(__('admin.landing.faq_a'))->rows(2),
                    ])
                    ->defaultItems(0),
            ]),
            Section::make(__('admin.landing.form'))->columns(2)->schema([
                Toggle::make('blocks.form.enabled')->label(__('admin.landing.form_enabled'))->default(true),
                TextInput::make('blocks.form.title')->label(__('admin.landing.form_title'))->maxLength(80),
                TextInput::make('notify_email')
                    ->label(__('admin.landing.notify_email'))
                    ->helperText(__('admin.landing.notify_email_help'))
                    ->email()
                    ->maxLength(120),
                TextInput::make('blocks.cta.band')->label(__('admin.landing.cta_band'))->maxLength(160)->columnSpanFull(),
                TextInput::make('blocks.cta.button')->label(__('admin.landing.cta_button'))->maxLength(40),
            ]),
            Section::make(__('admin.sections.seo'))->columns(2)->schema([
                AiTextActions::attach(
                    TextInput::make('seo_title')->label(__('admin.fields.seo_title'))->maxLength(80),
                    ['seo', 'rewrite', 'translate'],
                    [
                        'titleField' => 'title',
                        'contentField' => 'blocks.hero.lead',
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

    public static function frontI18nSpec(): string
    {
        return FrontI18nForm::SPEC_LANDING;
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
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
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
