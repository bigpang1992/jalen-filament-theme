<?php

namespace App\Filament\Pages;

use App\Support\AppModules;
use App\Support\FrontSkin;
use App\Support\FrontTemplates;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use UnitEnum;

class SiteKindSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?string $slug = 'site-kind';

    protected static ?int $navigationSort = 105;

    protected static bool $shouldRegisterNavigation = true;

    protected string $view = 'filament.pages.site-kind-settings';

    /** @var array<string, mixed> */
    public ?array $data = [];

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

        return $schema
            ->columns(1)
            ->components([
                Section::make(__('admin.site.section_kind'))
                    ->description(__('admin.site.section_kind_help'))
                    ->schema([
                        Select::make('site_kind')
                            ->label(__('admin.site.kind'))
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
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $kind = (string) ($data['site_kind'] ?? SiteKind::STARTER);
        $skin = (string) ($data['front_skin'] ?? '');
        $previous = SiteKind::current();

        SiteRuntime::setKind($kind, true);
        if ($skin !== '' && FrontTemplates::find($skin, $kind) !== null) {
            FrontSkin::apply($skin);
        } elseif ($skin === '' && $previous === $kind) {
            FrontSkin::clear();
        }

        Notification::make()
            ->title(__('admin.site.saved'))
            ->body(__('admin.site.saved_help', [
                'kind' => SiteKind::label($kind),
                'modules' => implode('、', AppModules::enabledList()) ?: '—',
            ]))
            ->success()
            ->send();
    }
}
