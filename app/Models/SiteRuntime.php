<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Once;

/**
 * 站点运行时：当前站点类型、皮肤、落地页首页。单行表。
 */
class SiteRuntime extends Model
{
    protected $table = 'jalen_site_runtime';

    protected $fillable = [
        'site_kind',
        'front_skin',
        'landing_home_id',
    ];

    public static function current(): self
    {
        return once(function (): self {
            if (! Schema::hasTable((new static())->getTable())) {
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
