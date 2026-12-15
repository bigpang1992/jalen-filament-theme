<?php

namespace Jalen\FilamentTheme\Foundation\Concerns;

use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Illuminate\Database\Eloquent\Model;

/**
 * Filament 资源级 RBAC：按 {permissionPrefix}.view/create/update/delete 判定。
 */
trait HasResourcePermissions
{
  protected static function adminHasPermission(string $ability): bool
  {
    $user = FoundationConfig::authUser();

    return $user instanceof AdminUser
        && $user->hasPermission(static::$permissionPrefix.'.'.$ability);
  }

  public static function canViewAny(): bool
  {
    return static::adminHasPermission('view');
  }

  public static function canCreate(): bool
  {
    return static::adminHasPermission('create');
  }

  public static function canEdit(Model $record): bool
  {
    return static::adminHasPermission('update');
  }

  public static function canEditAny(): bool
  {
    return static::adminHasPermission('update');
  }

  public static function canDelete(Model $record): bool
  {
    return static::adminHasPermission('delete');
  }

  public static function canDeleteAny(): bool
  {
    return static::adminHasPermission('delete');
  }

  public static function canForceDelete(Model $record): bool
  {
    return static::adminHasPermission('delete');
  }

  public static function canForceDeleteAny(): bool
  {
    return static::adminHasPermission('delete');
  }

  public static function canRestore(Model $record): bool
  {
    return static::adminHasPermission('update');
  }

  public static function canRestoreAny(): bool
  {
    return static::adminHasPermission('update');
  }
}