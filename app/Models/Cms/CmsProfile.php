<?php

namespace App\Models\Cms;

use App\Models\Concerns\HasFrontI18n;
use Illuminate\Database\Eloquent\Model;

class CmsProfile extends Model
{
    use HasFrontI18n;

    protected $table = 'cms_profiles';

    protected $guarded = [];

    protected $casts = [
        'i18n' => 'array',
    ];

    public static function current(): self
    {
        return once(function (): self {
            return static::query()->first() ?? new static();
        });
    }
}
