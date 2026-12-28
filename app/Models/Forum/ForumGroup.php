<?php

namespace App\Models\Forum;

use App\Models\Concerns\HasFrontI18n;
use App\Models\Shop\ShopCustomerGroup;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ForumGroup extends Model
{
    use HasFrontI18n;

    protected $table = 'forum_groups';

    protected $guarded = [];

    protected $casts = [
        'i18n' => 'array',
        'is_level' => 'boolean',
        'min_exp' => 'integer',
        'can_view' => 'boolean',
        'can_post' => 'boolean',
        'can_reply' => 'boolean',
        'can_upload' => 'boolean',
        'can_message' => 'boolean',
        'can_attach' => 'boolean',
        'can_rate' => 'boolean',
        'daily_thread_limit' => 'integer',
        'daily_reply_limit' => 'integer',
    ];

    /** @return HasMany<ForumProfile, $this> */
    public function profiles(): HasMany
    {
        return $this->hasMany(ForumProfile::class, 'group_id');
    }

    /** @return BelongsTo<ShopCustomerGroup, $this> */
    public function shopCustomerGroup(): BelongsTo
    {
        return $this->belongsTo(ShopCustomerGroup::class, 'shop_customer_group_id');
    }
}
