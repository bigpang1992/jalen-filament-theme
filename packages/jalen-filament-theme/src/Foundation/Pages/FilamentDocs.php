<?php

namespace Jalen\FilamentTheme\Foundation\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Jalen\FilamentTheme\Foundation\Concerns\TranslatesAdminPageLabels;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\Foundation\Support\FilamentDocsCatalog;
use Livewire\Attributes\Url;
use Throwable;

class FilamentDocs extends Page
{
  use TranslatesAdminPageLabels;

  protected static string $adminLabelKey = 'filament_docs';

  protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

  protected static ?string $slug = 'filament-docs';

  protected static ?int $navigationSort = 97;

  protected static bool $shouldRegisterNavigation = false;

  protected string $view = 'jalen-filament-theme::foundation.pages.filament-docs';

  #[Url(as: 'p', history: true, keep: false, except: '')]
  public string $path = '';

  #[Url(as: 'q', except: '')]
  public string $q = '';

  public function mount(): void
  {
    if (! FilamentDocsCatalog::isInstalled()) {
      $this->path = '';

      return;
    }

    if ($this->path === '') {
      $default = FilamentDocsCatalog::defaultPath();
      if ($default !== null) {
        $this->redirect(static::docUrl($default), navigate: true);
      }

      return;
    }

    try {
      $normalized = FilamentDocsCatalog::normalizePath($this->path);
    } catch (Throwable) {
      $this->redirect(static::getUrl(), navigate: true);

      return;
    }

    if (! FilamentDocsCatalog::exists($normalized)) {
      $this->redirect(static::getUrl(), navigate: true);

      return;
    }

    $this->path = $normalized;
  }

  public static function canAccess(): bool
  {
    $user = FoundationConfig::authUser();

    return $user instanceof AdminUser && $user->hasPermission('filament_docs.view');
  }

  public static function docUrl(string $path): string
  {
    return static::getUrl(['p' => FilamentDocsCatalog::normalizePath($path)]);
  }

  public function getMaxContentWidth(): Width|string|null
  {
    return Width::Full;
  }

  public function getTitle(): string|Htmlable
  {
    if ($this->path !== '') {
      return FilamentDocsCatalog::pageTitle($this->path)
          ?? __('jalen-filament-theme::foundation.nav.filament_docs');
    }

    return __('jalen-filament-theme::foundation.nav.filament_docs');
  }

  public function getHeading(): string|Htmlable
  {
    return new HtmlString('');
  }

  /** @return array<string, array{label: string, items: list<array<string, mixed>}> */
  public function navigationTree(): array
  {
    $query = mb_strtolower(trim($this->q));
    $tree = [];

    foreach (FilamentDocsCatalog::navigation() as $section => $group) {
      $items = [];

      foreach ($group['items'] as $item) {
        if ($query !== '' && ! str_contains(mb_strtolower($item['title']), $query)
            && ! str_contains(mb_strtolower($item['path']), $query)) {
          continue;
        }

        $items[] = [
          'title' => $item['title'],
          'path' => $item['path'],
          'url' => static::docUrl($item['path']),
          'active' => $this->path === $item['path'],
        ];
      }

      if ($items === []) {
        continue;
      }

      $tree[$section] = [
        'label' => $group['label'],
        'items' => $items,
      ];
    }

    return $tree;
  }

  public function documentHtml(): ?string
  {
    if ($this->path === '' || ! FilamentDocsCatalog::exists($this->path)) {
      return null;
    }

    return FilamentDocsCatalog::renderHtml(
      $this->path,
      static::getUrl(),
    );
  }

  public function officialUrl(): ?string
  {
    return $this->path !== ''
      ? FilamentDocsCatalog::officialUrl($this->path)
      : null;
  }

  public function isInstalled(): bool
  {
    return FilamentDocsCatalog::isInstalled();
  }

  public function pageCount(): int
  {
    return count(FilamentDocsCatalog::pages());
  }
}
