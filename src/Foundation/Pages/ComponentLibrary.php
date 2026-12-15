<?php

namespace Jalen\FilamentTheme\Foundation\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Jalen\FilamentTheme\ComponentCatalog;
use Jalen\FilamentTheme\Foundation\Concerns\TranslatesAdminPageLabels;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Livewire\Attributes\Locked;

class ComponentLibrary extends Page
{
  use TranslatesAdminPageLabels;

  protected static string $adminLabelKey = 'components';

  protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquaresPlus;

  protected static ?string $slug = 'component-library/{category?}';

  protected static ?int $navigationSort = 95;

  protected static bool $shouldRegisterNavigation = false;

  protected string $view = 'jalen-filament-theme::foundation.pages.component-library';

  #[Locked]
  public ?string $category = null;

  /** @var array<string, bool> */
  public array $loadedDemos = [];

  public function mount(?string $category = null): void
  {
    if (filled($category) && ! ComponentCatalog::isValidCategory($category)) {
      $this->redirect(static::getUrl(), navigate: true);

      return;
    }

    $this->category = filled($category) ? $category : null;

    if ($this->category === null) {
      return;
    }

    foreach (array_slice(ComponentCatalog::itemsForCategory($this->category), 0, 2) as $item) {
      if (! empty($item['class']) && isset($item['id'])) {
        $this->loadedDemos[$item['id']] = true;
      }
    }
  }

  public function getMaxContentWidth(): Width|string|null
  {
    return Width::Full;
  }

  public function getTitle(): string|Htmlable
  {
    if ($this->category !== null) {
      return ComponentCatalog::categoryLabel($this->category) ?? __('jalen-filament-theme::foundation.nav.components');
    }

    return __('jalen-filament-theme::foundation.nav.components');
  }

  public static function canAccess(): bool
  {
    $user = FoundationConfig::authUser();

    return $user instanceof AdminUser && $user->hasPermission('components.view');
  }

  /** @return list<array<string, mixed>> */
  public function categoryIndex(): array
  {
    $out = [];

    foreach (ComponentCatalog::grouped() as $slug => $items) {
      $card = ComponentCatalog::categoryCard($slug) ?? [
        'label' => $slug,
        'blurb' => '',
        'icon' => 'forms',
      ];

      $out[] = [
        'slug' => $slug,
        'label' => $card['label'],
        'blurb' => $card['blurb'],
        'icon' => $card['icon'],
        'count' => count($items),
        'url' => static::getUrl(['category' => $slug]),
      ];
    }

    return $out;
  }

  /** @return list<array<string, mixed>> */
  public function categoryItems(): array
  {
    if ($this->category === null) {
      return [];
    }

    return ComponentCatalog::itemsForCategory($this->category);
  }

  public function indexUrl(): string
  {
    return static::getUrl();
  }

  public function loadDemo(string $id): void
  {
    if ($id === '' || isset($this->loadedDemos[$id])) {
      return;
    }

    if (ComponentCatalog::find($id) === null) {
      return;
    }

    $this->loadedDemos[$id] = true;
  }

  /** @param  array<string, mixed>  $item */
  public function isEagerDemo(array $item): bool
  {
    $demo = (string) ($item['demo'] ?? '');

    return ! in_array($demo, [
      'basic', 'line', 'donut', 'bar', 'round', 'radial', 'single-round',
    ], true);
  }
}