<?php

namespace Jalen\FilamentTheme\Foundation\Support;

use Jalen\FilamentTheme\Foundation\Models\AdminPermission;
use Jalen\FilamentTheme\Foundation\Models\AdminRole;

/**
 * Foundation 基线权限点（RBAC + 系统页）。
 */
final class AdminPermissions
{
  /** @return array<string, string> */
  public static function groups(): array
  {
    return [
      'users' => '会员',
      'settings' => '站点设置',
      'components' => '组件库',
      'filament_docs' => 'Filament 文档',
      'ai' => 'AI 文案',
      'admins' => '管理员',
      'roles' => '角色',
      'permissions' => '权限点',
      'menus' => '菜单',
      'shop' => '商店',
      'hr' => '人力资源',
      'projects' => '项目',
      'blog' => '博客',
    ];
  }

  /** @return array<string, array{name: string, order: int}> */
  public static function definitions(): array
  {
    return [
      'users.view' => ['name' => '会员 · 查看', 'order' => 71],
      'users.create' => ['name' => '会员 · 新建', 'order' => 72],
      'users.update' => ['name' => '会员 · 编辑', 'order' => 73],
      'users.delete' => ['name' => '会员 · 删除', 'order' => 74],
      'settings.manage' => ['name' => '站点设置 · 管理', 'order' => 91],
      'components.view' => ['name' => '组件库 · 查看', 'order' => 96],
      'filament_docs.view' => ['name' => 'Filament 文档 · 查看', 'order' => 97],
      'ai.manage' => ['name' => 'AI 文案 · 配置', 'order' => 98],
      'ai.use' => ['name' => 'AI 文案 · 使用', 'order' => 99],
      'admins.view' => ['name' => '管理员 · 查看', 'order' => 101],
      'admins.create' => ['name' => '管理员 · 新建', 'order' => 102],
      'admins.update' => ['name' => '管理员 · 编辑', 'order' => 103],
      'admins.delete' => ['name' => '管理员 · 删除', 'order' => 104],
      'roles.view' => ['name' => '角色 · 查看', 'order' => 111],
      'roles.create' => ['name' => '角色 · 新建', 'order' => 112],
      'roles.update' => ['name' => '角色 · 编辑', 'order' => 113],
      'roles.delete' => ['name' => '角色 · 删除', 'order' => 114],
      'permissions.view' => ['name' => '权限点 · 查看', 'order' => 121],
      'permissions.create' => ['name' => '权限点 · 新建', 'order' => 122],
      'permissions.update' => ['name' => '权限点 · 编辑', 'order' => 123],
      'permissions.delete' => ['name' => '权限点 · 删除', 'order' => 124],
      'menus.view' => ['name' => '菜单 · 查看', 'order' => 131],
      'menus.create' => ['name' => '菜单 · 新建', 'order' => 132],
      'menus.update' => ['name' => '菜单 · 编辑', 'order' => 133],
      'menus.delete' => ['name' => '菜单 · 删除', 'order' => 134],
      'shop.view' => ['name' => '商店 · 查看', 'order' => 201],
      'shop.create' => ['name' => '商店 · 新建', 'order' => 202],
      'shop.update' => ['name' => '商店 · 编辑', 'order' => 203],
      'shop.delete' => ['name' => '商店 · 删除', 'order' => 204],
      'hr.view' => ['name' => '人力资源 · 查看', 'order' => 211],
      'hr.create' => ['name' => '人力资源 · 新建', 'order' => 212],
      'hr.update' => ['name' => '人力资源 · 编辑', 'order' => 213],
      'hr.delete' => ['name' => '人力资源 · 删除', 'order' => 214],
      'projects.view' => ['name' => '项目 · 查看', 'order' => 221],
      'projects.create' => ['name' => '项目 · 新建', 'order' => 222],
      'projects.update' => ['name' => '项目 · 编辑', 'order' => 223],
      'projects.delete' => ['name' => '项目 · 删除', 'order' => 224],
      'blog.view' => ['name' => '博客 · 查看', 'order' => 231],
      'blog.create' => ['name' => '博客 · 新建', 'order' => 232],
      'blog.update' => ['name' => '博客 · 编辑', 'order' => 233],
      'blog.delete' => ['name' => '博客 · 删除', 'order' => 234],
    ];
  }

  /** @return array<int, string> */
  public static function slugs(): array
  {
    return array_keys(self::definitions());
  }

  public static function groupKey(string $slug): string
  {
    $parts = explode('.', $slug, 2);

    return $parts[0] !== '' ? $parts[0] : 'other';
  }

  public static function groupLabel(string $slug): string
  {
    $key = self::groupKey($slug);

    return self::groups()[$key] ?? $key;
  }

  public static function moduleSlug(string $groupKey): string
  {
    return 'mod.'.$groupKey;
  }

  public static function isModuleSlug(string $slug): bool
  {
    return str_starts_with($slug, 'mod.');
  }

  public static function isBaselineSlug(string $slug): bool
  {
    if (array_key_exists($slug, self::definitions())) {
      return true;
    }

    if (! self::isModuleSlug($slug)) {
      return false;
    }

    $key = substr($slug, 4);

    return array_key_exists($key, self::groups());
  }

  /** @return array<string, array{label: string, options: array<int, string>}> */
  public static function groupedOptionsFromDatabase(): array
  {
    $grouped = [];

    $permissions = AdminPermission::query()
      ->where('slug', 'not like', 'mod.%')
      ->orderBy('order')
      ->orderBy('id')
      ->get(['id', 'name', 'slug', 'parent_id']);

    foreach ($permissions as $permission) {
      $key = self::groupKey((string) $permission->slug);
      if (! isset($grouped[$key])) {
        $grouped[$key] = [
          'label' => self::groups()[$key] ?? $key,
          'options' => [],
        ];
      }

      $grouped[$key]['options'][(int) $permission->id] = $permission->name.' ['.$permission->slug.']';
    }

    $order = array_keys(self::groups());
    uksort($grouped, function (string $a, string $b) use ($order): int {
      $ia = array_search($a, $order, true);
      $ib = array_search($b, $order, true);
      $ia = $ia === false ? 999 : $ia;
      $ib = $ib === false ? 999 : $ib;

      return $ia <=> $ib ?: strcmp($a, $b);
    });

    return $grouped;
  }

  public static function sync(): void
  {
    $groupIds = [];
    $groupOrder = 0;

    foreach (self::groups() as $key => $label) {
      $groupOrder += 100;
      $parent = AdminPermission::query()->updateOrCreate(
        ['slug' => self::moduleSlug($key)],
        [
          'name' => $label,
          'order' => $groupOrder,
          'parent_id' => 0,
          'http_method' => null,
          'http_path' => null,
        ],
      );
      $groupIds[$key] = (int) $parent->id;
    }

    foreach (self::definitions() as $slug => $meta) {
      $key = self::groupKey($slug);

      AdminPermission::query()->updateOrCreate(
        ['slug' => $slug],
        [
          'name' => $meta['name'],
          'order' => $meta['order'],
          'parent_id' => $groupIds[$key] ?? 0,
          'http_method' => null,
          'http_path' => null,
        ],
      );
    }

    $role = AdminRole::query()->where('slug', 'administrator')->first();

    if (! $role) {
      return;
    }

    $permissionIds = AdminPermission::query()
      ->where('slug', 'not like', 'mod.%')
      ->pluck('id')
      ->all();
    $role->permissions()->syncWithoutDetaching($permissionIds);
  }
}