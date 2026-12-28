<?php

namespace Jalen\FilamentTheme\Foundation\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Jalen\FilamentTheme\Foundation\FoundationConfig;

/**
 * 通用站点设置单例（foundation_site_settings 表）。
 *
 * 表名由 FoundationConfig 动态决定，静态分析无法从迁移推断字段；未落库的空实例各字段均为 null。
 *
 * @property string|null $site_name
 * @property string|null $site_logo
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $notify_email
 * @property bool|null $notify_enabled
 * @property string|null $currency_code
 * @property float|null $tax_rate
 * @property string|null $favicon
 * @property bool|null $visual_edit_enabled
 * @property string|null $contact_note
 * @property string|null $announcement
 * @property bool|null $front_maintenance
 * @property string|null $maintenance_message
 */
class SiteSetting extends Model
{
  protected $fillable = [
    'site_name',
    'site_logo',
    'phone',
    'email',
    'notify_email',
    'notify_enabled',
    'currency_code',
    'tax_rate',
    'favicon',
    'visual_edit_enabled',
    'contact_note',
    'announcement',
    'front_maintenance',
    'maintenance_message',
  ];

  protected $casts = [
    'front_maintenance' => 'boolean',
    'notify_enabled' => 'boolean',
    'visual_edit_enabled' => 'boolean',
    'tax_rate' => 'float',
  ];

  public function getTable()
  {
    return FoundationConfig::$siteSettingsTable;
  }

  public static function current(): self
  {
    // 同请求内 brandName/brandLogo/前台 View composer 会多次取站点设置；
    // Schema::hasTable 走 information_schema，重复调用在 Windows/本地尤其贵。
    return once(function (): self {
      if (! once(fn (): bool => Schema::hasTable((new static())->getTable()))) {
        return new static();
      }

      return static::query()->first() ?? new static();
    });
  }

  /** 后台品牌名：优先站点设置，否则回退应用名。 */
  public function brandName(string $fallback = 'Jalen'): string
  {
    return filled($this->site_name) ? (string) $this->site_name : $fallback;
  }

  /** 后台左上角 Logo URL；未设置时返回 null，由调用方决定默认图。 */
  public function brandLogoUrl(): ?string
  {
    if (blank($this->site_logo)) {
      return null;
    }

    $logo = (string) $this->site_logo;

    if (str_starts_with($logo, 'http://') || str_starts_with($logo, 'https://')) {
      return $logo;
    }

    if (Storage::disk('public')->exists($logo)) {
      return Storage::disk('public')->url($logo);
    }

    return asset(ltrim($logo, '/'));
  }

  /** 前台 favicon。未上传时返回 null，由组件回退默认图标。 */
  public function faviconUrl(): ?string
  {
    if (blank($this->favicon)) {
      return null;
    }

    $icon = (string) $this->favicon;

    if (str_starts_with($icon, 'http://') || str_starts_with($icon, 'https://')) {
      return $icon;
    }

    if (Storage::disk('public')->exists($icon)) {
      return Storage::disk('public')->url($icon);
    }

    return asset(ltrim($icon, '/'));
  }
}
