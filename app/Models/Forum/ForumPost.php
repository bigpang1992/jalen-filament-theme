<?php

namespace App\Models\Forum;

use App\Models\Shop\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ForumPost extends Model
{
    protected $table = 'forum_posts';

    protected $guarded = [];

    protected $casts = [
        'floor' => 'integer',
        'is_first' => 'boolean',
        'like_count' => 'integer',
        'edited_at' => 'datetime',
        'rating_total' => 'integer',
        'rating_count' => 'integer',
    ];

    /** @return HasMany<ForumAttachment, $this> */
    public function attachments(): HasMany
    {
        return $this->hasMany(ForumAttachment::class, 'post_id');
    }

    /** @return HasMany<ForumPostRevision, $this> */
    public function revisions(): HasMany
    {
        return $this->hasMany(ForumPostRevision::class, 'post_id');
    }

    /** @return HasMany<ForumRating, $this> */
    public function ratings(): HasMany
    {
        return $this->hasMany(ForumRating::class, 'post_id');
    }

    /** @return BelongsTo<ForumThread, $this> */
    public function thread(): BelongsTo
    {
        return $this->belongsTo(ForumThread::class, 'thread_id');
    }

    /** @return BelongsTo<Customer, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    /** @return BelongsTo<self, $this> */
    public function quoted(): BelongsTo
    {
        return $this->belongsTo(self::class, 'quote_post_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ForumThread::PUBLISHED);
    }

    public function isPublished(): bool
    {
        return $this->status === ForumThread::PUBLISHED;
    }

    public function isOwnedBy(?int $customerId): bool
    {
        return $customerId !== null && (int) $this->customer_id === $customerId;
    }
}
