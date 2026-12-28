<?php

namespace App\Models\Forum;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ForumImageUsage extends Model
{
    protected $table = 'forum_image_usages';

    protected $guarded = [];

    protected $casts = [
        'is_hidden' => 'boolean',
    ];

    /** @return BelongsTo<ForumThread, $this> */
    public function thread(): BelongsTo
    {
        return $this->belongsTo(ForumThread::class, 'thread_id');
    }

    /** @return BelongsTo<ForumPost, $this> */
    public function post(): BelongsTo
    {
        return $this->belongsTo(ForumPost::class, 'post_id');
    }

    public function isPreview(): bool
    {
        return $this->post_id === null;
    }
}
