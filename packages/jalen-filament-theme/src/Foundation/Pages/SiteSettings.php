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
      'favicon' => $site->favicon,
      'phone' => $site->phone,
      'email' => $site->email,
      'notify_enabled' => ! array_key_exists('notify_enabled', $site->getAttributes()) || (bool) $site->notify_enabled,
      'notify_email' => $site->notify_email,
      'currency_code' => $site->currency_code ?: 'CNY',
      'tax_rate' => $site->tax_rate ?? 0,
      'contact_note' => $site->contact_note,
      'announcement' => $site->announcement,
      'front_maintenance' => (bool) $site->front_maintenance,
      'maintenance_message' => $site->maintenance_message,
      'visual_edit_enabled' => (bool) $site->visual_edit_enabled,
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
            FileUpload::make('favicon')
              ->label(__('jalen-filament-theme::foundation.site.favicon'))
              ->helperText(__('jalen-filament-theme::foundation.site.favicon_help'))
              ->disk('public')
              ->directory('foundation/favicon')
              ->visibility('public')
              ->acceptedFileTypes([
                'image/png',
                'image/svg+xml',
                'image/webp',
                'image/x-icon',
                'image/vnd.microsoft.icon',
              ])
              ->maxSize(512)
              ->nullable(),
          ]),
        Section::make(__('jalen-filament-theme::foundation.site.section_contact'))
          ->compact()
          ->columns(['md' => 2])
          ->visible(fn (): bool => self::showContact() || self::showNotify() || self::showCommerce())
          ->schema([
            TextInput::make('phone')->label(__('jalen-filament-theme::foundation.site.phone'))->maxLength(50)
              ->visible(fn (): bool => self::showContact())
              ->dehydrated(fn (): bool => self::showContact()),
            TextInput::make('email')->label(__('jalen-filament-theme::foundation.site.email'))->email()->maxLength(255)
              ->visible(fn (): bool => self::showContact())
              ->dehydrated(fn (): bool => self::showContact()),
            Toggle::make('notify_enabled')
              ->label(__('jalen-filament-theme::foundation.site.notify_enabled'))
              ->helperText(__('jalen-filament-theme::foundation.site.notify_enabled_help'))
              ->default(true)
              ->inline(false)
              ->visible(fn (): bool => self::showNotify())
              ->dehydrated(fn (): bool => self::showNotify()),
            TextInput::make('notify_email')
              ->label(__('jalen-filament-theme::foundation.site.notify_email'))
              ->helperText(__('jalen-filament-theme::foundation.site.notify_email_help'))
              ->email()
              ->maxLength(255)
              ->visible(fn (): bool => self::showNotify())
              ->dehydrated(fn (): bool => self::showNotify()),
            TextInput::make('currency_code')
              ->label(__('jalen-filament-theme::foundation.site.currency_code'))
              ->helperText(__('jalen-filament-theme::foundation.site.currency_code_help'))
              ->maxLength(8)
              ->rule('regex:/^[A-Za-z]{3}$/')
              ->dehydrateStateUsing(fn (?string $state): string => strtoupper(trim((string) $state)))
              ->visible(fn (): bool => self::showCommerce())
              ->dehydrated(fn (): bool => self::showCommerce()),
            TextInput::make('tax_rate')
              ->label(__('jalen-filament-theme::foundation.site.tax_rate'))
              ->helperText(__('jalen-filament-theme::foundation.site.tax_rate_help'))
              ->numeric()
              ->minValue(0)
              ->maxValue(100)
              ->step(0.01)
              ->visible(fn (): bool => self::showCommerce())
              ->dehydrated(fn (): bool => self::showCommerce()),
            AiTextActions::attach(
              Textarea::make('contact_note')
                ->label(__('jalen-filament-theme::foundation.site.contact_note'))
                ->rows(3)
                ->columnSpanFull()
                ->visible(fn (): bool => self::showContact())
                ->dehydrated(fn (): bool => self::showContact()),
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
            Toggle::make('visual_edit_enabled')
              ->label(__('jalen-filament-theme::foundation.site.visual_edit'))
              ->helperText(__('jalen-filament-theme::foundation.site.visual_edit_help'))
              ->default(false)
              ->inline(false)
              ->visible(fn (): bool => self::showVisualEdit())
              ->dehydrated(fn (): bool => self::showVisualEdit()),
          ]),
      ])
      ->statePath('data');
  }

  private static function showContact(): bool
  {
    return (bool) config('jalen-foundation.site_settings.show_contact', true);
  }

  private static function showNotify(): bool
  {
    return (bool) config('jalen-foundation.site_settings.show_notify', true);
  }

  private static function showCommerce(): bool
  {
    return (bool) config('jalen-foundation.site_settings.show_commerce', true);
  }

  private static function showVisualEdit(): bool
  {
    return (bool) config('jalen-foundation.site_settings.show_visual_edit', true);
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