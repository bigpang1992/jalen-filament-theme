<?php

namespace App\Models\Forum;

use App\Models\Shop\Customer;
use App\Models\Shop\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Laravel\Scout\Searchable;

class ForumThread extends Model
{
    use Searchable;

    public const PENDING = 'pending';

    public const PUBLISHED = 'published';

    public const REJECTED = 'rejected';

    public const DELETED = 'deleted';

    protected $table = 'forum_threads';

    protected $guarded = [];

    protected $casts = [
        'is_sticky' => 'boolean',
        'is_digest' => 'boolean',
        'is_closed' => 'boolean',
        'view_count' => 'integer',
        'reply_count' => 'integer',
        'like_count' => 'integer',
        'favorite_count' => 'integer',
        'last_floor' => 'integer',
        'last_posted_at' => 'datetime',
        'price' => 'float',
        'read_exp' => 'integer',
        'has_attachment' => 'boolean',
        'paid_unlisted' => 'boolean',
        'bounty' => 'integer',
        'bounty_closed_at' => 'datetime',
        'sticky_until' => 'datetime',
        'highlight_until' => 'datetime',
    ];

    /** @return BelongsToMany<ForumTag, $this> */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(ForumTag::class, 'forum_thread_tag', 'thread_id', 'tag_id');
    }

    /** @return HasMany<ForumAttachment, $this> */
    public function attachments(): HasMany
    {
        return $this->hasMany(ForumAttachment::class, 'thread_id');
    }

    public function shouldBeSearchable(): bool
    {
        return $this->status === self::PUBLISHED;
    }

    /**
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => (int) $this->id,
            'title' => (string) $this->title,
        ];
    }

    public function isPinned(): bool
    {
        return $this->is_sticky || ($this->sticky_until?->isFuture() ?? false);
    }

    public function isHighlighted(): bool
    {
        return $this->highlight_until?->isFuture() ?? false;
    }

    public function hasOpenBounty(): bool
    {
        return (int) $this->bounty > 0 && $this->bounty_closed_at === null;
    }

    /** @return BelongsTo<ForumBoard, $this> */
    public function board(): BelongsTo
    {
        return $this->belongsTo(ForumBoard::class, 'board_id');
    }

    /** @return BelongsTo<ForumThreadType, $this> */
    public function type(): BelongsTo
    {
        return $this->belongsTo(ForumThreadType::class, 'type_id');
    }

    /** @return BelongsTo<Customer, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    /** @return BelongsTo<Customer, $this> */
    public function lastPoster(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'last_poster_id');
    }

    /** @return HasMany<ForumPost, $this> */
    public function posts(): HasMany
    {
        return $this->hasMany(ForumPost::class, 'thread_id');
    }

    /** @return HasOne<ForumPost, $this> */
    public function firstPost(): HasOne
    {
        return $this->hasOne(ForumPost::class, 'thread_id')->where('is_first', true);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /** @return BelongsTo<Product, $this> */
    public function paidProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'paid_product_id');
    }

    /** @return HasMany<ForumPollOption, $this> */
    public function pollOptions(): HasMany
    {
        return $this->hasMany(ForumPollOption::class, 'thread_id')->orderBy('sort')->orderBy('id');
    }

    /** @return HasMany<ForumThreadPurchase, $this> */
    public function purchases(): HasMany
    {
        return $this->hasMany(ForumThreadPurchase::class, 'thread_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::PUBLISHED);
    }

    public function isPublished(): bool
    {
        return $this->status === self::PUBLISHED;
    }

    public function isPaid(): bool
    {
        return (float) $this->price > 0;
    }

    public function isOwnedBy(?int $customerId): bool
    {
        return $customerId !== null && (int) $this->customer_id === $customerId;
    }
}
