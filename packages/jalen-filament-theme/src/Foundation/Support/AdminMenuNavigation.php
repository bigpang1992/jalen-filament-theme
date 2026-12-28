<?php

namespace Jalen\FilamentTheme\Foundation\Support;

use Filament\Facades\Filament;
use Filament\Navigation\NavigationBuilder;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Page;
use Filament\Resources\Resource;
use Illuminate\Support\Facades\Request;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminMenu;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;

final class AdminMenuNavigation
{
  private const URI_NAV_KEYS = [
    '/' => 'dashboard',
    'system' => 'system_overview',
    'users' => 'users',
    'admin-users' => 'admins',
    'admin-roles' => 'roles',
    'admin-permissions' => 'permissions',
    'admin-menus' => 'menus',
    'settings' => 'settings',
    'ai-settings' => 'ai_settings',
    'security-overview' => 'security_overview',
    'ops-status' => 'ops_status',
    'component-library' => 'components',
    'filament-docs' => 'filament_docs',
  ];

  private const GROUP_KEYS = [
    '会员' => 'members',
    '权限管理' => 'rbac',
    '系统' => 'system',
  ];

  public static function build(NavigationBuilder $builder): NavigationBuilder
  {
    $user = FoundationConfig::authUser();
    $allowedIds = null;

    if ($user instanceof AdminUser && ! $user->isSuperAdmin()) {
      $allowedIds = $user->menuIds();
    }

    $menus = self::visibleMenus();
    $byParent = $menus->groupBy(fn (AdminMenu $menu): int => (int) $menu->parent_id);

    /** @var list<array{label: string, items: list<NavigationItem>}> $groups */
    $groups = [];
    /** @var list<NavigationItem> $ungrouped */
    $ungrouped = [];

    foreach ($byParent->get(0, collect()) as $root) {
      $children = $byParent->get((int) $root->id, collect());

      if ($children->isNotEmpty()) {
        $items = [];

        foreach ($children as $child) {
          if ($allowedIds !== null && ! in_array((int) $child->id, $allowedIds, true)) {
            continue;
          }

          if (blank($child->uri)) {
            continue;
          }

          $items[] = self::item($child);
        }

        if ($items !== []) {
          $groups[] = [
            'label' => self::label($root),
            'items' => $items,
          ];
        }

        continue;
      }

      if ($allowedIds !== null && ! in_array((int) $root->id, $allowedIds, true)) {
        continue;
      }

      if (blank($root->uri)) {
        continue;
      }

      $ungrouped[] = self::item($root);
    }

    return self::appendDiscoveredAppNavigation($builder, $groups, $ungrouped);
  }

  /**
   * 在库驱动菜单之后，追加 App\Filament 下自动发现的 Resource / Page（含徽章）。
   * 若 AdminMenu 已占用同一面板相对路径，则跳过，避免「仪表盘」等双写。
   * NavigationBuilder::group() 同名也会另起一组，因此 App 页归入「系统」等已有分组时按标签合并。
   *
   * @param  list<array{label: string, items: list<NavigationItem>}>  $groups
   * @param  list<NavigationItem>  $ungrouped
   */
  private static function appendDiscoveredAppNavigation(NavigationBuilder $builder, array $groups, array $ungrouped): NavigationBuilder
  {
    $panel = Filament::getCurrentOrDefaultPanel();

    if ($panel === null) {
      return self::emitNavigation($builder, $groups, $ungrouped);
    }

    $occupied = self::occupiedPanelUris();

    /** @var array<string, list<NavigationItem>> $grouped */
    $grouped = [];
    /** @var list<NavigationItem> $discoveredUngrouped */
    $discoveredUngrouped = [];

    foreach ($panel->getResources() as $resourceClass) {
      if (! is_subclass_of($resourceClass, Resource::class)) {
        continue;
      }

      if (! str_starts_with($resourceClass, 'App\\Filament\\')) {
        continue;
      }

      if (! $resourceClass::canAccess()) {
        continue;
      }

      if (! $resourceClass::shouldRegisterNavigation()) {
        continue;
      }

      $slug = self::normalizePanelUri((string) $resourceClass::getSlug($panel));

      if (isset($occupied[$slug])) {
        continue;
      }

      $group = $resourceClass::getNavigationGroup();
      $groupKey = $group === null ? '' : (string) $group;

      foreach ($resourceClass::getNavigationItems() as $item) {
        if ($groupKey === '') {
          $discoveredUngrouped[] = $item;
        } else {
          $grouped[$groupKey][] = $item;
        }
      }
    }

    foreach ($panel->getPages() as $pageClass) {
      if (! is_subclass_of($pageClass, Page::class)) {
        continue;
      }

      if (! str_starts_with($pageClass, 'App\\Filament\\')) {
        continue;
      }

      if (str_starts_with($pageClass, 'App\\Filament\\Pages\\Auth\\')) {
        continue;
      }

      if (! $pageClass::canAccess()) {
        continue;
      }

      if (! $pageClass::shouldRegisterNavigation()) {
        continue;
      }

      $pageUri = self::normalizePanelUri((string) $pageClass::getRoutePath($panel));

      if (isset($occupied[$pageUri])) {
        continue;
      }

      $group = $pageClass::getNavigationGroup();
      $groupKey = $group === null ? '' : (string) $group;

      foreach ($pageClass::getNavigationItems() as $item) {
        if ($groupKey === '') {
          $discoveredUngrouped[] = $item;
        } else {
          $grouped[$groupKey][] = $item;
        }
      }
    }

    foreach ($discoveredUngrouped as $item) {
      $ungrouped[] = $item;
    }

    $indexByLabel = [];

    foreach ($groups as $index => $group) {
      $indexByLabel[$group['label']] = $index;
    }

    foreach ($grouped as $label => $items) {
      if (isset($indexByLabel[$label])) {
        $merged = array_merge($groups[$indexByLabel[$label]]['items'], $items);
        usort($merged, fn (NavigationItem $left, NavigationItem $right): int => $left->getSort() <=> $right->getSort());
        $groups[$indexByLabel[$label]]['items'] = $merged;

        continue;
      }

      $indexByLabel[$label] = count($groups);
      $groups[] = [
        'label' => $label,
        'items' => $items,
      ];
    }

    return self::emitNavigation($builder, $groups, $ungrouped);
  }

  /**
   * @param  list<array{label: string, items: list<NavigationItem>}>  $groups
   * @param  list<NavigationItem>  $ungrouped
   */
  private static function emitNavigation(NavigationBuilder $builder, array $groups, array $ungrouped): NavigationBuilder
  {
    foreach ($ungrouped as $item) {
      $builder->item($item);
    }

    foreach ($groups as $group) {
      $builder->group($group['label'], $group['items']);
    }

    return $builder;
  }

  /**
   * 可见菜单（同请求内 Filament 可能多次重建导航，避免重复查库）。
   *
   * @return \Illuminate\Support\Collection<int, AdminMenu>
   */
  private static function visibleMenus()
  {
    return once(static fn () => AdminMenus::constrainActiveModules(
      AdminMenu::query()->where('show', true)
    )
      ->orderBy('order')
      ->orderBy('id')
      ->get());
  }

  /**
   * @return array<string, true> 规范化后的面板相对路径（`/` 表示首页）
   */
  private static function occupiedPanelUris(): array
  {
    $occupied = [];

    // 包含 show=false 的隐藏菜单：否则自动发现会把这些页面重新追加回导航
    foreach (AdminMenu::query()->get() as $menu) {
      $uri = $menu->uri;

      if (! is_string($uri) || $uri === '') {
        continue;
      }

      $occupied[self::normalizePanelUri($uri)] = true;
    }

    return $occupied;
  }

  private static function normalizePanelUri(string $uri): string
  {
    $trimmed = trim($uri);

    if ($trimmed === '' || $trimmed === '/') {
      return '/';
    }

    return ltrim($trimmed, '/');
  }

  private static function item(AdminMenu $menu): NavigationItem
  {
    $url = self::url((string) $menu->uri);

    return NavigationItem::make(self::label($menu))
      ->icon(filled($menu->icon) ? (string) $menu->icon : null)
      ->url($url)
      ->isActiveWhen(fn (): bool => self::isActive((string) $menu->uri))
      ->sort((int) $menu->order);
  }

  public static function label(AdminMenu $menu): string
  {
    $custom = $menu->translatedTitle();

    if ($custom !== null) {
      return $custom;
    }

    $fallback = (string) $menu->title;

    if (blank($menu->uri)) {
      $groupKey = self::GROUP_KEYS[$fallback] ?? null;

      if ($groupKey === null) {
        return $fallback;
      }

      return self::trans('jalen-filament-theme::foundation.group.'.$groupKey, $fallback);
    }

    $rawUri = (string) $menu->uri;
    $navKey = ($rawUri === '/' || $rawUri === '')
      ? (self::URI_NAV_KEYS['/'] ?? null)
      : (self::URI_NAV_KEYS[ltrim($rawUri, '/')] ?? null);

    if ($navKey === null) {
      return $fallback;
    }

    return self::trans('jalen-filament-theme::foundation.nav.'.$navKey, $fallback);
  }

  private static function trans(string $key, string $fallback): string
  {
    $translated = (string) __($key);

    if ($translated === $key || $translated === '') {
      return $fallback;
    }

    return $translated;
  }

  public static function url(string $uri): string
  {
    $panel = FoundationConfig::panelPath();

    if ($uri === '/' || $uri === '') {
      return url('/'.$panel);
    }

    return url('/'.$panel.'/'.ltrim($uri, '/'));
  }

  private static function isActive(string $uri): bool
  {
    $panel = FoundationConfig::panelPath();

    if ($uri === '/' || $uri === '') {
      return Request::is($panel) || Request::is($panel.'/');
    }

    $path = $panel.'/'.ltrim($uri, '/');

    return Request::is($path) || Request::is($path.'/*');
  }
}
