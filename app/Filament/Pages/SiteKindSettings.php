<?php

namespace App\Filament\Pages;

use App\Support\AppModules;
use App\Support\FrontSkin;
use App\Support\FrontTemplates;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\JalenForm;
use UnitEnum;

/**
 * @property Schema $form
 */
class SiteKindSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?string $slug = 'site-kind';

    protected static ?int $navigationSort = 105;

    protected static bool $shouldRegisterNavigation = true;

    protected string $view = 'filament.pages.site-kind-settings';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public ?string $pendingKind = null;

    public ?string $pendingSkin = null;

    public static function canAccess(): bool
    {
        $user = FoundationConfig::authUser();

        return $user instanceof AdminUser && $user->hasPermission('settings.manage');
    }

    public static function getNavigationLabel(): string
    {
        return (string) __('admin.nav.site_kind');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return (string) __('admin.group.system');
    }

    public function getTitle(): string
    {
        return (string) __('admin.nav.site_kind');
    }

    public function mount(): void
    {
        $this->form->fill([
            'site_kind' => SiteKind::current(),
            'front_skin' => SiteRuntime::skin() ?? '',
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $kinds = [];
        foreach (SiteKind::implemented() as $kind) {
            $kinds[$kind] = SiteKind::label($kind);
        }

        return JalenForm::schema($schema, [
            JalenForm::fieldset((string) __('admin.site.section_kind'), [
                        Select::make('site_kind')
                            ->label(__('admin.site.kind'))
                            ->helperText(__('admin.site.section_kind_help'))
                            ->options($kinds)
                            ->live()
                            ->required(),
                        Select::make('front_skin')
                            ->label(__('admin.site.skin'))
                            ->options(function (Get $get): array {
                                $kind = (string) ($get('site_kind') ?: SiteKind::current());
                                $skins = ['' => __('admin.site.skin_none')];
                                foreach (FrontTemplates::all($kind) as $template) {
                                    $skins[$template['slug']] = $template['title'];
                                }

                                return $skins;
                            })
                            ->searchable(),
            ]),
        ])->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $kind = (string) ($data['site_kind'] ?? SiteKind::STARTER);
        $skin = (string) ($data['front_skin'] ?? '');

        if ($kind === SiteKind::current()) {
            $this->applySkin($kind, $skin, true);
            $this->notifySaved($kind);

            return;
        }

        $this->pendingKind = $kind;
        $this->pendingSkin = $skin;
        $this->mountAction('confirmKind');
    }

    public function confirmKindAction(): Action
    {
        return Action::make('confirmKind')
            ->requiresConfirmation()
            ->modalHeading(__('admin.site.seed_confirm_heading'))
            ->modalDescription(fn (): string => $this->seedWarning((string) $this->pendingKind))
            ->modalSubmitActionLabel(__('admin.site.seed_confirm_submit'))
            ->action(function (): void {
                $kind = (string) $this->pendingKind;
                if (! in_array($kind, SiteKind::implemented(), true)) {
                    return;
                }
                SiteRuntime::setKind($kind, true);
                $this->applySkin($kind, (string) $this->pendingSkin, false);
                $this->notifySaved($kind);
            });
    }

    private function applySkin(string $kind, string $skin, bool $allowClear): void
    {
        if ($skin !== '' && FrontTemplates::find($skin, $kind) !== null) {
            FrontSkin::apply($skin);

            return;
        }
        if ($allowClear && $skin === '') {
            FrontSkin::clear();
        }
    }

    private function notifySaved(string $kind): void
    {
        Notification::make()
            ->title(__('admin.site.saved'))
            ->body(__('admin.site.saved_help', [
                'kind' => SiteKind::label($kind),
                'modules' => implode('、', AppModules::enabledList()) ?: '—',
            ]))
            ->success()
            ->send();
    }

    private function seedWarning(string $kind): string
    {
        $key = match ($kind) {
            SiteKind::OFFICIAL => 'admin.site.seed_official',
            SiteKind::LANDING => 'admin.site.seed_landing',
            SiteKind::SHOP => 'admin.site.seed_shop',
            SiteKind::FORUM_SHOP => 'admin.site.seed_forum_shop',
            default => 'admin.site.seed_starter',
        };

        return (string) __($key);
    }
}
