<?php

namespace App\Models\Forum;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ForumBlock extends Model
{
    protected $table = 'forum_blocks';

    protected $guarded = [];

    protected $casts = [
        'customer_id' => 'integer',
        'blocked_id' => 'integer',
    ];

    /** @return BelongsTo<ForumProfile, $this> */
    public function blocker(): BelongsTo
    {
        return $this->belongsTo(ForumProfile::class, 'customer_id', 'customer_id');
    }

    /** @return BelongsTo<ForumProfile, $this> */
    public function blocked(): BelongsTo
    {
        return $this->belongsTo(ForumProfile::class, 'blocked_id', 'customer_id');
    }
}
