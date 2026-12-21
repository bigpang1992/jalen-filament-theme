<?php

namespace App\Filament\Pages;

use App\Support\FrontLocale;
use App\Support\SiteRuntime;
use BackedEnum;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use UnitEnum;

class FrontLocaleSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLanguage;

    protected static ?string $slug = 'front-locale';

    protected static ?int $navigationSort = 106;

    protected static bool $shouldRegisterNavigation = true;

    protected string $view = 'filament.pages.front-locale-settings';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = FoundationConfig::authUser();

        return $user instanceof AdminUser && $user->hasPermission('settings.manage');
    }

    public static function getNavigationLabel(): string
    {
        return (string) __('admin.nav.front_locale');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return (string) __('admin.group.system');
    }

    public function getTitle(): string
    {
        return (string) __('admin.nav.front_locale');
    }

    public function mount(): void
    {
        $this->form->fill([
            'front_i18n_enabled' => FrontLocale::i18nEnabled(),
            'front_default_locale' => FrontLocale::defaultCode(),
            'front_locales' => FrontLocale::supportedCodes(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('admin.site.section_locale'))
                    ->description(__('admin.site.section_locale_help'))
                    ->schema([
                        Toggle::make('front_i18n_enabled')
                            ->label(__('admin.site.i18n_enabled'))
                            ->helperText(__('admin.site.i18n_enabled_help'))
                            ->live()
                            ->inline(false),
                        Select::make('front_default_locale')
                            ->label(__('admin.site.default_locale'))
                            ->helperText(__('admin.site.default_locale_help'))
                            ->options(function (Get $get): array {
                                $enabled = (bool) $get('front_i18n_enabled');
                                $picked = $get('front_locales');
                                $codes = FrontLocale::codes();

                                if ($enabled && is_array($picked) && $picked !== []) {
                                    $codes = array_values(array_filter(
                                        $codes,
                                        fn (string $code): bool => in_array($code, $picked, true),
                                    ));
                                }

                                if ($codes === []) {
                                    $codes = [FrontLocale::DEFAULT];
                                }

                                $options = [];
                                foreach ($codes as $code) {
                                    $options[$code] = FrontLocale::label($code);
                                }

                                return $options;
                            })
                            ->required()
                            ->live(),
                        CheckboxList::make('front_locales')
                            ->label(__('admin.site.supported_locales'))
                            ->helperText(__('admin.site.supported_locales_help'))
                            ->options(FrontLocale::OPTIONS)
                            ->columns([
                                'default' => 1,
                                'md' => 2,
                                'xl' => 4,
                            ])
                            ->bulkToggleable()
                            ->live()
                            ->visible(fn (Get $get): bool => (bool) $get('front_i18n_enabled')),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $enabled = (bool) ($data['front_i18n_enabled'] ?? true);
        $default = (string) ($data['front_default_locale'] ?? FrontLocale::DEFAULT);
        $locales = $data['front_locales'] ?? FrontLocale::supportedCodes();
        if (! is_array($locales) || $locales === []) {
            $locales = FrontLocale::supportedCodes();
        }

        $saved = SiteRuntime::setFrontLocales($enabled, $default, $locales);

        $this->form->fill([
            'front_i18n_enabled' => $saved['enabled'],
            'front_default_locale' => $saved['default'],
            'front_locales' => $saved['locales'],
        ]);

        $notification = Notification::make()
            ->title(__('admin.site.saved'))
            ->success();

        if ($saved['corrected']) {
            $notification
                ->body(__('admin.site.locale_corrected', [
                    'locale' => FrontLocale::label($saved['default']),
                ]))
                ->warning();
        } else {
            $notification->body(__('admin.site.locale_saved_help'));
        }

        $notification->send();
    }
}
