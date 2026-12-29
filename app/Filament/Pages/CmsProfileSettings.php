<?php

namespace App\Filament\Pages;

use App\Filament\Support\FrontI18nForm;
use App\Models\Cms\CmsProfile;
use App\Support\AppModules;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use UnitEnum;

/**
 * @property Schema $form
 */
class CmsProfileSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhone;

    protected static ?string $slug = 'cms-profile';

    protected static ?int $navigationSort = 7;

    protected string $view = 'filament.pages.cms-profile-settings';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public static function isDiscovered(): bool
    {
        return AppModules::enabled('cms') && parent::isDiscovered();
    }

    public static function canAccess(): bool
    {
        $user = FoundationConfig::authUser();

        return AppModules::enabled('cms')
            && $user instanceof AdminUser
            && $user->hasPermission('cms.view');
    }

    public static function getNavigationLabel(): string
    {
        return (string) __('admin.nav.cms_profile');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return (string) __('admin.group.cms');
    }

    public function getTitle(): string
    {
        return (string) __('admin.nav.cms_profile');
    }

    public function mount(): void
    {
        $profile = CmsProfile::current();

        $this->form->fill(FrontI18nForm::unpackFill([
            'address' => $profile->address,
            'hours' => $profile->hours,
            'wechat' => $profile->wechat,
            'about_lead' => $profile->about_lead,
            'stats' => is_array($profile->stats) ? array_values($profile->stats) : [],
            'i18n' => $profile->i18n,
        ], FrontI18nForm::profileSpec()));
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('admin.cms.profile_section'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('address')->label(__('admin.cms.address'))->maxLength(255),
                        TextInput::make('hours')->label(__('admin.cms.hours'))->maxLength(120),
                        TextInput::make('wechat')->label(__('admin.cms.wechat'))->maxLength(80),
                        Textarea::make('about_lead')->label(__('admin.cms.about_lead'))->rows(6)->columnSpanFull(),
                        Repeater::make('stats')
                            ->label(__('admin.cms.stats'))
                            ->helperText(__('admin.cms.stats_help'))
                            ->schema([
                                TextInput::make('value')->label(__('admin.landing.stat_value'))->maxLength(40),
                                TextInput::make('label')->label(__('admin.landing.stat_label'))->maxLength(80),
                            ])
                            ->columns(2)
                            ->defaultItems(0)
                            ->columnSpanFull(),
                    ]),
                FrontI18nForm::section(FrontI18nForm::profileSpec()),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $user = FoundationConfig::authUser();
        abort_unless($user instanceof AdminUser && $user->hasPermission('cms.update'), 403);

        $data = FrontI18nForm::packSave(
            $this->form->getState(),
            FrontI18nForm::profileSpec(),
            CmsProfile::current()->i18n,
        );
        $profile = CmsProfile::query()->first() ?? new CmsProfile();
        $data['stats'] = FrontI18nForm::normalizeStats($data['stats'] ?? []);
        $profile->fill($data);
        $profile->save();

        Notification::make()
            ->title(__('admin.site.saved'))
            ->success()
            ->send();
    }
}
