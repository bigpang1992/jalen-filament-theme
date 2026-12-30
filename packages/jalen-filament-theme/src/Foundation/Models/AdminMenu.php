<?php

namespace Jalen\FilamentTheme\Foundation\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Jalen\FilamentTheme\Foundation\Support\AdminLocale;

/**
 * @property int $id
 * @property int $parent_id
 * @property int $order
 * @property string $title
 * @property array<string, string>|null $title_i18n
 * @property string|null $icon
 * @property string|null $uri
 * @property string|null $extension
 * @property bool $show
 */
class AdminMenu extends Model
{
  protected $table = 'admin_menu';

  protected $fillable = [
    'parent_id',
    'order',
    'title',
    'title_i18n',
    'icon',
    'uri',
    'extension',
    'show',
  ];

  protected $casts = [
    'parent_id' => 'integer',
    'order' => 'integer',
    'show' => 'boolean',
    'title_i18n' => 'array',
  ];

  protected static function booted(): void
  {
    static::deleting(function (AdminMenu $menu): void {
      $menu->roles()->detach();
      $menu->children()->each(function (AdminMenu $child): void {
        $child->delete();
      });
    });
  }

  public function parent(): BelongsTo
  {
    return $this->belongsTo(self::class, 'parent_id');
  }

  public function children(): HasMany
  {
    return $this->hasMany(self::class, 'parent_id')->orderBy('order');
  }

  public function roles(): BelongsToMany
  {
    return $this->belongsToMany(AdminRole::class, 'admin_role_menu', 'menu_id', 'role_id');
  }

  public function isGroup(): bool
  {
    return blank($this->uri);
  }

  public function translatedTitle(?string $locale = null): ?string
  {
    $locale = AdminLocale::normalize($locale ?? app()->getLocale());

    if ($locale === AdminLocale::DEFAULT) {
      return null;
    }

    $i18n = is_array($this->title_i18n) ? $this->title_i18n : [];
    $custom = trim((string) ($i18n[$locale] ?? ''));

    return $custom !== '' ? $custom : null;
  }

  /** @return array<string, string>|null */
  public static function normalizeTitleI18n(mixed $value): ?array
  {
    if (! is_array($value)) {
      return null;
    }

    $clean = [];

    foreach (AdminLocale::codes() as $code) {
      if ($code === AdminLocale::DEFAULT) {
        continue;
      }

      $text = trim((string) ($value[$code] ?? ''));

      if ($text !== '') {
        $clean[$code] = mb_substr($text, 0, 50);
      }
    }

    return $clean === [] ? null : $clean;
  }
}
