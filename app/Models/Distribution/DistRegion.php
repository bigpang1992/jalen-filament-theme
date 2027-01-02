<?php

declare(strict_types=1);

namespace App\Models\Distribution;

use App\Enums\Distribution\RegionLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class DistRegion extends Model
{
    protected $table = 'dist_regions';

    protected $fillable = [
        'code',
        'parent_id',
        'level',
        'name',
        'state_code',
        'zip_code',
        'fips_code',
        'is_active',
    ];

    protected $casts = [
        'parent_id' => 'integer',
        'level' => RegionLevel::class,
        'is_active' => 'boolean',
    ];

    /** @return BelongsTo<self, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<self, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** @return HasMany<DistRegionAgent, $this> */
    public function agents(): HasMany
    {
        return $this->hasMany(DistRegionAgent::class, 'region_id');
    }
}
