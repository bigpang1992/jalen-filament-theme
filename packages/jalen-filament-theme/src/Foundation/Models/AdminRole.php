<?php

namespace Jalen\FilamentTheme\Foundation\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 */
class AdminRole extends Model
{
  protected $table = 'admin_roles';

  protected $fillable = [
    'name',
    'slug',
  ];

  protected static function booted(): void
  {
    static::deleting(function (AdminRole $role): void {
      $role->users()->detach();
      $role->permissions()->detach();
      $role->menus()->detach();
    });
  }

  public function users()
  {
    return $this->belongsToMany(AdminUser::class, 'admin_role_users', 'role_id', 'user_id');
  }

  public function permissions()
  {
    return $this->belongsToMany(AdminPermission::class, 'admin_role_permissions', 'role_id', 'permission_id');
  }

  public function menus()
  {
    return $this->belongsToMany(AdminMenu::class, 'admin_role_menu', 'role_id', 'menu_id');
  }
}
