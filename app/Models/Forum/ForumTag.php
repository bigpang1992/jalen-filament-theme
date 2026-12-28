<?php

namespace App\Models\Forum;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ForumTag extends Model
{
    public const NAME_MAX = 30;

    protected $table = 'forum_tags';

    protected $guarded = [];

    protected $casts = [
        'thread_count' => 'integer',
        'is_active' => 'boolean',
    ];

    /** @return BelongsToMany<ForumThread, $this> */
    public function threads(): BelongsToMany
    {
        return $this->belongsToMany(ForumThread::class, 'forum_thread_tag', 'tag_id', 'thread_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
