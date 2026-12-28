<?php

namespace App\Models\Forum;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ForumFollow extends Model
{
    protected $table = 'forum_follows';

    protected $guarded = [];

    protected $casts = [
        'follower_id' => 'integer',
        'followee_id' => 'integer',
    ];

    /** @return BelongsTo<ForumProfile, $this> */
    public function follower(): BelongsTo
    {
        return $this->belongsTo(ForumProfile::class, 'follower_id', 'customer_id');
    }

    /** @return BelongsTo<ForumProfile, $this> */
    public function followee(): BelongsTo
    {
        return $this->belongsTo(ForumProfile::class, 'followee_id', 'customer_id');
    }
}
