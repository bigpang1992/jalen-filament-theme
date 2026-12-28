<?php

namespace App\Models\Forum;

use App\Models\Shop\Customer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ForumAttachment extends Model
{
    protected $table = 'forum_attachments';

    protected $guarded = [];

    protected $hidden = ['path'];

    protected $casts = [
        'thread_id' => 'integer',
        'post_id' => 'integer',
        'customer_id' => 'integer',
        'size' => 'integer',
        'min_exp' => 'integer',
        'credit_cost' => 'integer',
        'downloads' => 'integer',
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

    /** @return BelongsTo<Customer, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    /** @return HasMany<ForumAttachmentDownload, $this> */
    public function downloaders(): HasMany
    {
        return $this->hasMany(ForumAttachmentDownload::class, 'attachment_id');
    }

    public function sizeLabel(): string
    {
        $size = (int) $this->size;

        return match (true) {
            $size >= 1048576 => round($size / 1048576, 1).' MB',
            $size >= 1024 => round($size / 1024, 1).' KB',
            default => $size.' B',
        };
    }

    public function isOwnedBy(?int $customerId): bool
    {
        return $customerId !== null && (int) $this->customer_id === $customerId;
    }
}
