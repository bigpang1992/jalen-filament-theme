<?php

namespace App\Filament\Pages;

use App\Filament\Support\FrontI18nForm;
use App\Models\Cms\CmsProfile;
use App\Support\AppModules;
use BackedEnum;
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
            'stats_text' => self::statsToText($profile->stats),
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
                        Textarea::make('stats_text')->label(__('admin.cms.stats'))->helperText(__('admin.cms.stats_help'))->rows(8)->columnSpanFull(),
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
        $statsText = (string) ($data['stats_text'] ?? '');
        unset($data['stats_text']);
        $profile->fill($data);
        $profile->stats = self::textToStats($statsText);
        $profile->save();

        Notification::make()
            ->title(__('admin.site.saved'))
            ->success()
            ->send();
    }

    private static function statsToText(mixed $stats): string
    {
        if (! is_array($stats)) {
            return '';
        }

        $lines = [];
        foreach ($stats as $row) {
            if (! is_array($row)) {
                continue;
            }
            $lines[] = trim((string) ($row['value'] ?? '')).' | '.trim((string) ($row['label'] ?? ''));
        }

        return implode("\n", $lines);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private static function textToStats(string $text): array
    {
        $items = [];
        foreach (preg_split('/\r\n|\r|\n/', $text) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            [$value, $label] = array_pad(explode('|', $line, 2), 2, '');
            $items[] = ['value' => trim($value), 'label' => trim($label)];
        }

        return $items;
    }
}
