<?php

namespace App\Models;

use App\Support\TableExists;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Once;

/**
 * 站点运行时：当前站点类型、皮肤、落地页首页、前台多语言。单行表。
 */
class SiteRuntime extends Model
{
    protected $table = 'jalen_site_runtime';

    protected $fillable = [
        'site_kind',
        'front_skin',
        'landing_home_id',
        'front_i18n_enabled',
        'front_default_locale',
        'front_locales',
    ];

    protected $casts = [
        'front_i18n_enabled' => 'boolean',
        'front_locales' => 'array',
    ];

    public static function current(): self
    {
        return once(function (): self {
            if (! TableExists::has((new static())->getTable())) {
                return new static();
            }

            return static::query()->first() ?? new static();
        });
    }

    public static function forgetCurrent(): void
    {
        Once::flush();
    }
}
