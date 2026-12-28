<?php

namespace App\Models\Forum;

use App\Models\Concerns\HasFrontI18n;
use App\Models\Shop\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ForumMembershipPlan extends Model
{
    use HasFrontI18n;

    protected $table = 'forum_membership_plans';

    protected $guarded = [];

    protected $casts = [
        'i18n' => 'array',
        'duration_days' => 'integer',
        'shop_pay_percent' => 'integer',
        'free_paid_threads' => 'boolean',
        'is_active' => 'boolean',
        'priority' => 'integer',
    ];

    /** @return BelongsTo<ForumGroup, $this> */
    public function forumGroup(): BelongsTo
    {
        return $this->belongsTo(ForumGroup::class, 'forum_group_id');
    }

    /** @return HasMany<Product, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'membership_plan_id');
    }

    /** @return HasMany<ForumMembership, $this> */
    public function memberships(): HasMany
    {
        return $this->hasMany(ForumMembership::class, 'plan_id');
    }

    public function payRate(): float
    {
        $percent = (int) $this->shop_pay_percent;

        return $percent >= 1 && $percent <= 100 ? $percent / 100 : 1.0;
    }
}
