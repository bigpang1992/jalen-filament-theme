<?php

namespace App\Models\Forum;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ForumMessage extends Model
{
    protected $table = 'forum_messages';

    protected $guarded = [];

    protected $casts = [
        'conversation_id' => 'integer',
        'sender_id' => 'integer',
        'read_at' => 'datetime',
        'removed_at' => 'datetime',
    ];

    /** @return BelongsTo<ForumConversation, $this> */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(ForumConversation::class, 'conversation_id');
    }

    /** @return BelongsTo<ForumProfile, $this> */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(ForumProfile::class, 'sender_id', 'customer_id');
    }

    /** @return HasMany<ForumMessageReport, $this> */
    public function reports(): HasMany
    {
        return $this->hasMany(ForumMessageReport::class, 'message_id');
    }

    public function isRemoved(): bool
    {
        return $this->removed_at !== null;
    }
}
