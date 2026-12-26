<?php

namespace Jalen\FilamentTheme\Foundation\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class AdminPermission extends Model
{
  protected $table = 'admin_permissions';

  protected $fillable = [
    'name',
    'slug',
    'http_method',
    'http_path',
    'order',
    'parent_id',
  ];

  protected $casts = [
    'order' => 'integer',
    'parent_id' => 'integer',
  ];

  public function roles(): BelongsToMany
  {
    return $this->belongsToMany(AdminRole::class, 'admin_role_permissions', 'permission_id', 'role_id');
  }
}
