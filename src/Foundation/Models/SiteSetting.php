<?php

namespace Jalen\FilamentTheme\Foundation\Models;

use Illuminate\Database\Eloquent\Model;
use Jalen\FilamentTheme\Foundation\FoundationConfig;

/**
 * 通用站点设置单例（foundation_site_settings 表）。
 */
class SiteSetting extends Model
{
  protected $fillable = [
    'site_name',
    'site_logo',
    'phone',
    'email',
    'contact_note',
  ];

  public function getTable()
  {
    return FoundationConfig::$siteSettingsTable;
  }

  public static function current(): self
  {
    return static::query()->first() ?? new static();
  }
}