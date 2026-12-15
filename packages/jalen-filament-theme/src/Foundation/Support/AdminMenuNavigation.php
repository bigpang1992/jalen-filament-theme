<?php

namespace Jalen\FilamentTheme\Foundation\Support;

use Filament\Navigation\NavigationBuilder;
use Filament\Navigation\NavigationItem;
use Illuminate\Support\Facades\Request;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminMenu;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;

final class AdminMenuNavigation
{
  private const URI_NAV_KEYS = [
    '/' => 'dashboard',
    'users' => 'users',
    'admin-users' => 'admins',
    'admin-roles' => 'roles',
    'admin-permissions' => 'permissions',
    'admin-menus' => 'menus',
    'settings' => 'settings',
    'security-overview' => 'security_overview',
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

    $menus = AdminMenu::query()
      ->where('show', true)
      ->orderBy('order')
      ->orderBy('id')
      ->get();

    $byParent = $menus->groupBy(fn (AdminMenu $menu): int => (int) $menu->parent_id);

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
          $builder->group(self::label($root), $items);
        }

        continue;
      }

      if ($allowedIds !== null && ! in_array((int) $root->id, $allowedIds, true)) {
        continue;
      }

      if (blank($root->uri)) {
        continue;
      }

      $builder->item(self::item($root));
    }

    return $builder;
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