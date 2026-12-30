<?php

namespace App\Models\Forum;

use App\Models\Shop\Customer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ForumProfile extends Model
{
    public const ACTIVE = 'active';

    public const MUTED = 'muted';

    public const BANNED = 'banned';

    public const PM_ALL = 'all';

    public const PM_FOLLOWING = 'following';

    public const PM_NONE = 'none';

    public const PM_POLICIES = [self::PM_ALL, self::PM_FOLLOWING, self::PM_NONE];

    protected $table = 'forum_profiles';

    protected $fillable = [
        'customer_id',
        'username',
        'signature',
        'exp',
        'credit',
        'group_id',
        'group_locked',
        'status',
        'status_until',
        'thread_count',
        'reply_count',
        'last_checkin_on',
        'checkin_streak',
        'last_active_at',
        'muted_notifications',
        'pm_policy',
        'follower_count',
        'following_count',
    ];

    protected $casts = [
        'exp' => 'integer',
        'credit' => 'integer',
        'group_locked' => 'boolean',
        'status_until' => 'datetime',
        'thread_count' => 'integer',
        'reply_count' => 'integer',
        'last_checkin_on' => 'date',
        'checkin_streak' => 'integer',
        'last_active_at' => 'datetime',
        'muted_notifications' => 'array',
        'follower_count' => 'integer',
        'following_count' => 'integer',
    ];

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    /** @return BelongsTo<ForumGroup, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(ForumGroup::class, 'group_id');
    }

    public function effectiveStatus(): string
    {
        $status = (string) ($this->status ?: self::ACTIVE);
        if ($status !== self::ACTIVE && $this->status_until !== null && $this->status_until->isPast()) {
            return self::ACTIVE;
        }

        return $status;
    }

    public function isBanned(): bool
    {
        return $this->effectiveStatus() === self::BANNED;
    }

    public function isMuted(): bool
    {
        return $this->effectiveStatus() === self::MUTED;
    }

    public function hasCheckedInToday(): bool
    {
        return $this->last_checkin_on !== null && $this->last_checkin_on->isToday();
    }
}
