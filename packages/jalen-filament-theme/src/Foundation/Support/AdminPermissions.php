<?php

namespace Jalen\FilamentTheme\Foundation\Support;

use Illuminate\Database\Eloquent\Builder;
use Jalen\FilamentTheme\Foundation\Models\AdminPermission;
use Jalen\FilamentTheme\Foundation\Models\AdminRole;

/**
 * Foundation 权限点：包内基线（RBAC + 系统页）+ 接入方业务模块。
 *
 * 业务模块两种扩展方式（slug 一律 `{module}.{action}`）：
 * - 配置：config('jalen-foundation.permission_modules')，见包 README「权限 slug」；
 * - 代码：AdminPermissions::registerModule('shop', 'admin.group.shop', 200)（ServiceProvider::boot 内调用）。
 * 扩展后执行 `php artisan migrate` 或后台「权限点 → 同步基线」写库。
 */
final class AdminPermissions
{
  /** @var list<string> */
  public const CRUD_ACTIONS = ['view', 'create', 'update', 'delete'];

  /** 包内基线分组 key => 简体回退标签（展示走 foundation.permission_groups.*） */
  private const BASELINE_GROUPS = [
    'users' => '会员',
    'settings' => '站点设置',
    'components' => '组件库',
    'filament_docs' => 'Filament 文档',
    'ai' => 'AI 文案',
    'ops' => '运维',
    'admins' => '管理员',
    'roles' => '角色',
    'permissions' => '权限点',
    'menus' => '菜单',
  ];

  /** 包内基线 slug => [order, 简体回退名] */
  private const BASELINE_DEFINITIONS = [
    'users.view' => [71, '会员 · 查看'],
    'users.create' => [72, '会员 · 新建'],
    'users.update' => [73, '会员 · 编辑'],
    'users.delete' => [74, '会员 · 删除'],
    'settings.manage' => [91, '站点设置 · 管理'],
    'components.view' => [96, '组件库 · 查看'],
    'filament_docs.view' => [97, 'Filament 文档 · 查看'],
    'ai.manage' => [98, 'AI 文案 · 配置'],
    'ai.use' => [99, 'AI 文案 · 使用'],
    'ops.view' => [100, '运维 · 查看'],
    'admins.view' => [101, '管理员 · 查看'],
    'admins.create' => [102, '管理员 · 新建'],
    'admins.update' => [103, '管理员 · 编辑'],
    'admins.delete' => [104, '管理员 · 删除'],
    'roles.view' => [111, '角色 · 查看'],
    'roles.create' => [112, '角色 · 新建'],
    'roles.update' => [113, '角色 · 编辑'],
    'roles.delete' => [114, '角色 · 删除'],
    'permissions.view' => [121, '权限点 · 查看'],
    'permissions.create' => [122, '权限点 · 新建'],
    'permissions.update' => [123, '权限点 · 编辑'],
    'permissions.delete' => [124, '权限点 · 删除'],
    'menus.view' => [131, '菜单 · 查看'],
    'menus.create' => [132, '菜单 · 新建'],
    'menus.update' => [133, '菜单 · 编辑'],
    'menus.delete' => [134, '菜单 · 删除'],
  ];

  /** @var array<string, array{label: string, order: int, actions: list<string>}> */
  private static array $registered = [];

  /**
   * 代码方式注册业务模块权限。$label 可写翻译键（如 admin.group.shop）或直接文案。
   *
   * @param  list<string>  $actions
   */
  public static function registerModule(string $key, string $label, int $order = 300, array $actions = self::CRUD_ACTIONS): void
  {
    self::$registered[$key] = [
      'label' => $label,
      'order' => $order,
      'actions' => array_values($actions),
    ];
  }

  public static function forgetRegisteredModules(): void
  {
    self::$registered = [];
  }

  /** @return array<string, array{label: string, order: int, actions: list<string>}> */
  public static function modules(): array
  {
    $modules = [];

    foreach ((array) config('jalen-foundation.permission_modules', []) as $key => $meta) {
      if (! is_string($key) || $key === '') {
        continue;
      }

      $meta = is_array($meta) ? $meta : ['label' => (string) $meta];
      $modules[$key] = [
        'label' => (string) ($meta['label'] ?? $key),
        'order' => (int) ($meta['order'] ?? 300),
        'actions' => array_values((array) ($meta['actions'] ?? self::CRUD_ACTIONS)),
      ];
    }

    return array_merge($modules, self::$registered);
  }

  /** @return array<string, string> 分组 key => 当前语言标签 */
  public static function groups(): array
  {
    $groups = [];

    foreach (self::BASELINE_GROUPS as $key => $fallback) {
      $groups[$key] = self::translate('jalen-filament-theme::foundation.permission_groups.'.$key, $fallback);
    }

    foreach (self::modules() as $key => $module) {
      $groups[$key] = self::translate($module['label'], $module['label']);
    }

    return $groups;
  }

  /** @return array<string, array{name: string, order: int}> */
  public static function definitions(): array
  {
    $definitions = [];

    foreach (self::BASELINE_DEFINITIONS as $slug => [$order, $fallback]) {
      $definitions[$slug] = ['name' => self::displayName($slug, $fallback), 'order' => $order];
    }

    foreach (self::modules() as $key => $module) {
      $offset = 0;
      foreach ($module['actions'] as $action) {
        $offset++;
        $slug = $key.'.'.$action;
        $definitions[$slug] = ['name' => self::displayName($slug, $slug), 'order' => $module['order'] + $offset];
      }
    }

    return $definitions;
  }

  /** @return array<int, string> */
  public static function slugs(): array
  {
    return array_keys(self::definitions());
  }

  /**
   * 已知 slug 按当前语言拼「分组 · 动作」；自定义 slug 原样返回库内名称。
   */
  public static function displayName(string $slug, string $fallback): string
  {
    if (self::isModuleSlug($slug)) {
      return self::groups()[substr($slug, 4)] ?? $fallback;
    }

    $parts = explode('.', $slug, 2);
    if (count($parts) !== 2) {
      return $fallback;
    }

    [$group, $action] = $parts;
    $groups = self::groups();

    if (! isset($groups[$group])) {
      return $fallback;
    }

    $actionLabel = self::translate('jalen-filament-theme::foundation.permission_actions.'.$action, '');
    if ($actionLabel === '') {
      return $fallback;
    }

    return $groups[$group].' · '.$actionLabel;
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

  public static function isGroupRecord(AdminPermission $permission): bool
  {
    return ((int) $permission->parent_id) === 0
      || self::isModuleSlug((string) $permission->slug);
  }

  /**
   * 列表行名称：分组用模块名；已知动作用动作名，避免和父级分组重复。
   */
  public static function listName(AdminPermission $permission): string
  {
    $slug = (string) $permission->slug;
    $fallback = (string) $permission->name;

    if (self::isGroupRecord($permission)) {
      return self::displayName($slug, $fallback);
    }

    $parts = explode('.', $slug, 2);
    if (count($parts) === 2) {
      $actionLabel = self::translate('jalen-filament-theme::foundation.permission_actions.'.$parts[1], '');
      if ($actionLabel !== '') {
        return $actionLabel;
      }
    }

    return self::displayName($slug, $fallback);
  }

  /**
   * 列表「模块」筛选项：按库内顶级分组，含尚未从定义里摘掉的历史模块。
   *
   * @return array<string, string>
   */
  public static function moduleFilterOptions(): array
  {
    $options = [];

    AdminPermission::query()
      ->where('parent_id', 0)
      ->orderBy('order')
      ->orderBy('id')
      ->get(['id', 'name', 'slug'])
      ->each(function (AdminPermission $permission) use (&$options): void {
        $slug = (string) $permission->slug;
        $key = self::isModuleSlug($slug) ? substr($slug, 4) : $slug;
        if ($key === '' || ! self::isActiveGroup($key)) {
          return;
        }

        $options[$key] = self::displayName($slug, (string) $permission->name);
      });

    return $options;
  }

  /** @return list<string> */
  public static function catalogModuleKeys(): array
  {
    $keys = [];

    foreach ((array) config('jalen-foundation.site_module_catalog', []) as $key) {
      if (is_string($key) && $key !== '') {
        $keys[] = $key;
      }
    }

    return array_values(array_unique($keys));
  }

  /** @return list<string> */
  public static function inactiveModuleKeys(): array
  {
    return array_values(array_diff(self::catalogModuleKeys(), array_keys(self::modules())));
  }

  public static function isActiveGroup(string $group): bool
  {
    if (array_key_exists($group, self::BASELINE_GROUPS)) {
      return true;
    }

    if (array_key_exists($group, self::modules())) {
      return true;
    }

    return ! in_array($group, self::catalogModuleKeys(), true);
  }

  public static function isActiveSlug(string $slug): bool
  {
    if (self::isModuleSlug($slug)) {
      return self::isActiveGroup(substr($slug, 4));
    }

    return self::isActiveGroup(self::groupKey($slug));
  }

  /**
   * @param  Builder<AdminPermission>  $query
   * @return Builder<AdminPermission>
   */
  public static function constrainActiveQuery(Builder $query): Builder
  {
    foreach (self::inactiveModuleKeys() as $key) {
      $query->where('slug', '!=', self::moduleSlug($key))
        ->where('slug', 'not like', $key.'.%');
    }

    return $query;
  }

  public static function isBaselineSlug(string $slug): bool
  {
    if (array_key_exists($slug, self::definitions()) || array_key_exists($slug, self::BASELINE_DEFINITIONS)) {
      return true;
    }

    $group = self::isModuleSlug($slug) ? substr($slug, 4) : self::groupKey($slug);

    if (in_array($group, self::catalogModuleKeys(), true)) {
      if (self::isModuleSlug($slug)) {
        return true;
      }

      $parts = explode('.', $slug, 2);

      return count($parts) === 2 && in_array($parts[1], self::CRUD_ACTIONS, true);
    }

    if (! self::isModuleSlug($slug)) {
      return false;
    }

    return array_key_exists(substr($slug, 4), self::groups());
  }

  /** @return array<string, array{label: string, options: array<int, string>}> */
  public static function groupedOptionsFromDatabase(): array
  {
    $grouped = [];
    $groups = self::groups();

    $permissions = self::constrainActiveQuery(
      AdminPermission::query()
        ->where('slug', 'not like', 'mod.%')
        ->orderBy('order')
        ->orderBy('id')
    )->get(['id', 'name', 'slug', 'parent_id']);

    foreach ($permissions as $permission) {
      $slug = (string) $permission->slug;
      $key = self::groupKey($slug);
      if (! self::isActiveGroup($key)) {
        continue;
      }
      if (! isset($grouped[$key])) {
        $grouped[$key] = [
          'label' => $groups[$key] ?? $key,
          'options' => [],
        ];
      }

      $grouped[$key]['options'][(int) $permission->id] = self::displayName($slug, (string) $permission->name).' ['.$slug.']';
    }

    $order = array_keys($groups);
    uksort($grouped, function (string $a, string $b) use ($order): int {
      $ia = array_search($a, $order, true);
      $ib = array_search($b, $order, true);
      $ia = $ia === false ? 999 : $ia;
      $ib = $ib === false ? 999 : $ib;

      return $ia <=> $ib ?: strcmp($a, $b);
    });

    return $grouped;
  }

  /**
   * 角色表单树形权限数据：模块父节点优先取语言包，其次回退库内 mod.* 名称，避免出现 raw 英文 key。
   * 子项只展示简洁动作名，slug 放在 meta 供搜索与核对。
   *
   * @return list<array<string, mixed>>
   */
  public static function groupedTreeFromDatabase(): array
  {
    $groups = self::groups();
    $dbGroupLabels = [];

    self::constrainActiveQuery(
      AdminPermission::query()->where('slug', 'like', 'mod.%')
    )->get(['slug', 'name'])->each(function (AdminPermission $row) use (&$dbGroupLabels): void {
      $key = substr((string) $row->slug, 4);
      if ($key !== '' && filled($row->name)) {
        $dbGroupLabels[$key] = (string) $row->name;
      }
    });

    $tree = [];
    $permissions = self::constrainActiveQuery(
      AdminPermission::query()
        ->where('slug', 'not like', 'mod.%')
        ->orderBy('order')
        ->orderBy('id')
    )->get(['id', 'name', 'slug', 'parent_id']);

    foreach ($permissions as $permission) {
      $slug = (string) $permission->slug;
      $key = self::groupKey($slug);
      if (! self::isActiveGroup($key)) {
        continue;
      }

      if (! isset($tree[$key])) {
        $tree[$key] = [
          'key' => 'perm-group:'.$key,
          'id' => null,
          'label' => $groups[$key] ?? $dbGroupLabels[$key] ?? $key,
          'meta' => $key,
          'selectable' => false,
          'children' => [],
        ];
      }

      $actionLabel = self::listName($permission);
      $tree[$key]['children'][] = [
        'key' => 'perm:'.$permission->id,
        'id' => (int) $permission->id,
        'label' => $actionLabel,
        'meta' => $slug,
        'selectable' => true,
      ];
    }

    $order = array_keys($groups);
    uksort($tree, function (string $a, string $b) use ($order): int {
      $ia = array_search($a, $order, true);
      $ib = array_search($b, $order, true);
      $ia = $ia === false ? 999 : $ia;
      $ib = $ib === false ? 999 : $ib;

      return $ia <=> $ib ?: strcmp($a, $b);
    });

    return array_values($tree);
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

  private static function translate(string $key, string $fallback): string
  {
    if ($key === '' || ! str_contains($key, '.') || str_contains($key, ' ')) {
      return $fallback;
    }

    $translated = __($key);

    return is_string($translated) && $translated !== $key && $translated !== '' ? $translated : $fallback;
  }
}
