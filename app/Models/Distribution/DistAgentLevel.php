<?php

declare(strict_types=1);

namespace App\Models\Distribution;

use App\Models\Shop\Customer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class DistAgentLevel extends Model
{
    protected $table = 'dist_agent_levels';

    protected $fillable = [
        'name',
        'slug',
        'rank',
        'rate',
        'peer_rate',
        'dividend_weight',
        'min_direct_count',
        'min_team_count',
        'min_personal_sales',
        'min_team_sales',
        'allow_region_agent',
        'is_active',
        'sort',
    ];

    protected $casts = [
        'rank' => 'integer',
        'rate' => 'float',
        'peer_rate' => 'float',
        'dividend_weight' => 'float',
        'min_direct_count' => 'integer',
        'min_team_count' => 'integer',
        'min_personal_sales' => 'float',
        'min_team_sales' => 'float',
        'allow_region_agent' => 'boolean',
        'is_active' => 'boolean',
        'sort' => 'integer',
    ];

    /** @return HasMany<Customer, $this> */
    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class, 'dist_agent_level_id');
    }
}
