<?php

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShopCustomerGroup extends Model
{
    protected $table = 'shop_customer_groups';

    protected $guarded = [];

    protected $casts = [
        'discount_percent' => 'integer',
        'level_rank' => 'integer',
        'min_spend' => 'float',
        'min_growth' => 'integer',
        'maintain_spend' => 'float',
        'validity_days' => 'integer',
        'points_rate' => 'float',
        'is_default' => 'boolean',
        'is_active' => 'boolean',
        'sort' => 'integer',
    ];

    /** @return HasMany<Customer, $this> */
    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class, 'customer_group_id');
    }

    public function payRate(): float
    {
        $percent = (int) $this->discount_percent;
        if ($percent < 1 || $percent > 100) {
            return 1.0;
        }

        return $percent / 100;
    }
}
