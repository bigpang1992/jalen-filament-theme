<?php

namespace Jalen\FilamentTheme\Foundation\Support;

use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Jalen\FilamentTheme\Foundation\Models\AdminMenu;
use Jalen\FilamentTheme\Foundation\Models\AdminRole;

/**
 * Foundation 侧栏菜单基线（会员 / RBAC / 系统）。
 * 首页「仪表盘」由 App\Filament\Pages\Dashboard 注册，勿在此再插 uri=/，否则侧栏双写。
 */
final class AdminMenus
{
  /** @return list<array{title: string, icon: ?string, uri: ?string, show: int, children?: list}> */
  public static function baselineTree(): array
  {
    return [
      [
        'title' => '会员',
        'icon' => 'heroicon-o-users',
        'uri' => null,
        'show' => 1,
        'children' => [
          ['title' => '会员', 'icon' => 'heroicon-o-users', 'uri' => 'users', 'show' => 1],
        ],
      ],
      [
        'title' => '权限管理',
        'icon' => 'heroicon-o-shield-check',
        'uri' => null,
        'show' => 1,
        'children' => [
          ['title' => '管理员', 'icon' => 'heroicon-o-user-group', 'uri' => 'admin-users', 'show' => 1],
          ['title' => '角色管理', 'icon' => 'heroicon-o-shield-check', 'uri' => 'admin-roles', 'show' => 1],
          ['title' => '权限点', 'icon' => 'heroicon-o-key', 'uri' => 'admin-permissions', 'show' => 1],
          ['title' => '菜单管理', 'icon' => 'heroicon-o-bars-3', 'uri' => 'admin-menus', 'show' => 1],
        ],
      ],
      [
        'title' => '系统',
        'icon' => 'heroicon-o-cog-6-tooth',
        'uri' => null,
        'show' => 1,
        'children' => [
          ['title' => '系统概览', 'icon' => 'heroicon-o-chart-bar', 'uri' => 'system', 'show' => 1],
          ['title' => '站点设置', 'icon' => 'heroicon-o-cog-6-tooth', 'uri' => 'settings', 'show' => 1],
          ['title' => 'AI 设置', 'icon' => 'heroicon-o-sparkles', 'uri' => 'ai-settings', 'show' => 1],
          ['title' => '安全概览', 'icon' => 'heroicon-o-lock-closed', 'uri' => 'security-overview', 'show' => 1],
          ['title' => '运维状态', 'icon' => 'heroicon-o-server-stack', 'uri' => 'ops-status', 'show' => 1],
          ['title' => '组件库', 'icon' => 'heroicon-o-squares-plus', 'uri' => 'component-library', 'show' => 1],
          ['title' => 'Filament 文档', 'icon' => 'heroicon-o-book-open', 'uri' => 'filament-docs', 'show' => 1],
        ],
      ],
    ];
  }

  public static function syncBaseline(): void
  {
    DB::table('admin_role_menu')->delete();
    if (Schema::hasTable('admin_permission_menu')) {
      DB::table('admin_permission_menu')->delete();
    }
    DB::table('admin_menu')->delete();

    $order = 0;
    $allIds = [];

    foreach (self::baselineTree() as $node) {
      $order += 10;
      $parentId = self::insertNode($node, 0, $order);
      $allIds[] = $parentId;

      foreach ($node['children'] ?? [] as $child) {
        $order += 10;
        $allIds[] = self::insertNode($child, $parentId, $order);
      }
    }

    $roleId = AdminRole::query()->where('slug', 'administrator')->value('id');

    if (! $roleId || $allIds === []) {
      return;
    }

    $now = now();
    $rows = array_map(
      fn (int $menuId): array => [
        'role_id' => $roleId,
        'menu_id' => $menuId,
        'created_at' => $now,
        'updated_at' => $now,
      ],
      $allIds,
    );

    DB::table('admin_role_menu')->insert($rows);
  }

  /**
   * 增量把系统页挂到「系统」分组（已存在同 uri 则跳过），并授权给 administrator 角色。
   * 供后续迁移使用；syncBaseline() 会清空重建，不适合已上线库。
   */
  public static function ensureSystemChild(string $title, string $icon, string $uri): void
  {
    if (! Schema::hasTable('admin_menu') || AdminMenu::query()->where('uri', $uri)->exists()) {
      return;
    }

    $parentId = (int) (AdminMenu::query()->where('title', '系统')->where('parent_id', 0)->value('id') ?? 0);
    $order = (int) (AdminMenu::query()->where('parent_id', $parentId)->max('order') ?? 0) + 10;

    $menuId = self::insertNode(['title' => $title, 'icon' => $icon, 'uri' => $uri, 'show' => 1], $parentId, $order);

    $roleId = AdminRole::query()->where('slug', 'administrator')->value('id');

    if ($roleId && Schema::hasTable('admin_role_menu')) {
      DB::table('admin_role_menu')->insert([
        'role_id' => $roleId,
        'menu_id' => $menuId,
        'created_at' => now(),
        'updated_at' => now(),
      ]);
    }
  }

  public static function moduleExtension(string $module): string
  {
    return 'module:'.$module;
  }

  /**
   * 角色表单 with(['children' => fn]) 会传入 HasMany，不能把参数收成 Eloquent Builder。
   *
   * @template TQuery of Builder<AdminMenu>|Relation<AdminMenu, \Illuminate\Database\Eloquent\Model, *>
   *
   * @param  TQuery  $query
   * @return TQuery
   */
  public static function constrainActiveModules(Builder|Relation $query): Builder|Relation
  {
    $inactive = AdminPermissions::inactiveModuleKeys();

    if ($inactive === []) {
      return $query;
    }

    $tags = array_map(fn (string $key): string => self::moduleExtension($key), $inactive);

    return $query->where(function (QueryBuilder $inner) use ($tags): void {
      $inner->whereNull('extension')
        ->orWhere('extension', '')
        ->orWhereNotIn('extension', $tags);
    });
  }

  /** @param  array{title: string, icon: ?string, uri: ?string, show: int}  $node */
  private static function insertNode(array $node, int $parentId, int $order): int
  {
    return (int) AdminMenu::query()->insertGetId([
      'parent_id' => $parentId,
      'order' => $order,
      'title' => $node['title'],
      'title_i18n' => null,
      'icon' => $node['icon'] ?? null,
      'uri' => $node['uri'] ?? null,
      'extension' => '',
      'show' => (int) ($node['show'] ?? 1),
      'created_at' => now(),
      'updated_at' => now(),
    ]);
  }
}
