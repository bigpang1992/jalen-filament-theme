<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Support\AiCs\AiCsSettings;
use App\Support\AppModules;
use App\Support\FrontLocale;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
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
class AiCsSettingsPage extends Page
{
    protected static string $appModule = 'ai_cs';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $slug = 'ai-cs-settings';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.ai-cs-settings';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public static function isDiscovered(): bool
    {
        return AppModules::hasCustomerService() && parent::isDiscovered();
    }

    public static function canAccess(): bool
    {
        $user = FoundationConfig::authUser();

        return AppModules::hasCustomerService()
            && $user instanceof AdminUser
            && $user->hasPermission('ai_cs.view');
    }

    public static function getNavigationLabel(): string
    {
        return (string) __('admin.nav.ai_cs_settings');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return (string) __('admin.group.ai_cs');
    }

    public function getTitle(): string
    {
        return static::getNavigationLabel();
    }

    public function mount(): void
    {
        $row = AiCsSettings::current();
        $fill = [
            'enabled' => (bool) $row->enabled,
            'allow_order_lookup' => (bool) $row->allow_order_lookup,
        ];
        $welcome = is_array($row->welcome) ? $row->welcome : [];
        foreach (FrontLocale::codes() as $code) {
            $fill['welcome_'.$code] = (string) ($welcome[$code] ?? '');
        }
        $this->form->fill($fill);
    }

    public function form(Schema $schema): Schema
    {
        $welcomeFields = [];
        foreach (FrontLocale::OPTIONS as $code => $label) {
            $welcomeFields[] = Textarea::make('welcome_'.$code)
                ->label(__('admin.ai_cs.welcome').' · '.$label)
                ->rows(2)
                ->maxLength(240);
        }

        return $schema
            ->columns(1)
            ->components([
                Section::make(__('admin.ai_cs.section_switch'))->schema([
                    Toggle::make('enabled')->label(__('admin.ai_cs.enabled'))->inline(false),
                    Toggle::make('allow_order_lookup')->label(__('admin.ai_cs.allow_order_lookup'))
                        ->helperText(__('admin.ai_cs.allow_order_lookup_help'))
                        ->inline(false),
                ]),
                Section::make(__('admin.ai_cs.section_welcome'))->schema($welcomeFields),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $user = FoundationConfig::authUser();
        abort_unless($user instanceof AdminUser && $user->hasPermission('ai_cs.update'), 403);

        AiCsSettings::save($this->form->getState());
        Notification::make()->title(__('admin.ai_cs.saved'))->success()->send();
    }
}
