<?php

namespace Jalen\FilamentTheme\Foundation\Pages;

use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Jalen\FilamentTheme\Ai\Support\AiTextActions;
use Jalen\FilamentTheme\Foundation\Concerns\TranslatesAdminPageLabels;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\Foundation\Models\SiteSetting;
use Jalen\FilamentTheme\ImageUpload;
use Jalen\FilamentTheme\Support\AdminUpload;

class SiteSettings extends Page
{
  use TranslatesAdminPageLabels;

  protected static string $adminLabelKey = 'settings';

  protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

  protected static ?string $slug = 'settings';

  protected static ?int $navigationSort = 90;

  protected static bool $shouldRegisterNavigation = false;

  protected string $view = 'jalen-filament-theme::foundation.pages.site-settings';

  /** @var array<string, mixed> */
  public ?array $data = [];

  public static function canAccess(): bool
  {
    $user = FoundationConfig::authUser();

    return $user instanceof AdminUser && $user->hasPermission('settings.manage');
  }

  public function getMaxContentWidth(): Width|string|null
  {
    return Width::Full;
  }

  public function mount(): void
  {
    $site = SiteSetting::current();

    $this->form->fill([
      'site_name' => $site->site_name ?: config('app.name', 'My App'),
      'site_logo' => $site->site_logo,
      'phone' => $site->phone,
      'email' => $site->email,
      'contact_note' => $site->contact_note,
      'announcement' => $site->announcement,
      'front_maintenance' => (bool) $site->front_maintenance,
      'maintenance_message' => $site->maintenance_message,
    ]);
  }

  public function form(Schema $schema): Schema
  {
    return $schema
      ->columns(1)
      ->components([
        Section::make(__('jalen-filament-theme::foundation.site.section_brand'))
          ->compact()
          ->columns(['md' => 2])
          ->schema([
            TextInput::make('site_name')
              ->label(__('jalen-filament-theme::foundation.site.site_name'))
              ->required()
              ->maxLength(255),
            AdminUpload::applyImageLimits(
              ImageUpload::style(
                FileUpload::make('site_logo')
                  ->label(__('jalen-filament-theme::foundation.site.site_logo'))
                  ->disk('public')
                  ->directory('foundation/'.date('Ymd').'/system')
                  ->visibility('public')
                  ->nullable(),
                ImageUpload::VARIANT_COVER
              ),
              2048
            ),
          ]),
        Section::make(__('jalen-filament-theme::foundation.site.section_contact'))
          ->compact()
          ->columns(['md' => 2])
          ->schema([
            TextInput::make('phone')->label(__('jalen-filament-theme::foundation.site.phone'))->maxLength(50),
            TextInput::make('email')->label(__('jalen-filament-theme::foundation.site.email'))->email()->maxLength(255),
            AiTextActions::attach(
              Textarea::make('contact_note')
                ->label(__('jalen-filament-theme::foundation.site.contact_note'))
                ->rows(3)
                ->columnSpanFull(),
              ['generate', 'rewrite', 'translate'],
              ['fieldKind' => 'note'],
            ),
          ]),
        Section::make(__('jalen-filament-theme::foundation.site.section_front'))
          ->description(__('jalen-filament-theme::foundation.site.section_front_help'))
          ->compact()
          ->columns(['md' => 2])
          ->schema([
            TextInput::make('announcement')
              ->label(__('jalen-filament-theme::foundation.site.announcement'))
              ->helperText(__('jalen-filament-theme::foundation.site.announcement_help'))
              ->maxLength(500)
              ->columnSpanFull(),
            Toggle::make('front_maintenance')
              ->label(__('jalen-filament-theme::foundation.site.front_maintenance'))
              ->helperText(__('jalen-filament-theme::foundation.site.front_maintenance_help'))
              ->inline(false),
            TextInput::make('maintenance_message')
              ->label(__('jalen-filament-theme::foundation.site.maintenance_message'))
              ->maxLength(500),
          ]),
      ])
      ->statePath('data');
  }

  public function save(): void
  {
    $data = $this->form->getState();
    $site = SiteSetting::query()->first() ?? new SiteSetting();
    $site->fill($data);
    $site->save();

    Notification::make()
      ->title(__('jalen-filament-theme::foundation.site.saved'))
      ->success()
      ->send();
  }
}