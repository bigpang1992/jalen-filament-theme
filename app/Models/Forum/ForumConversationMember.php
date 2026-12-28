<?php

namespace App\Models\Forum;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ForumConversationMember extends Model
{
    protected $table = 'forum_conversation_members';

    protected $guarded = [];

    protected $casts = [
        'conversation_id' => 'integer',
        'customer_id' => 'integer',
        'peer_id' => 'integer',
        'unread_count' => 'integer',
        'cleared_before_id' => 'integer',
        'is_hidden' => 'boolean',
        'last_message_at' => 'datetime',
    ];

    /** @return BelongsTo<ForumConversation, $this> */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(ForumConversation::class, 'conversation_id');
    }

    /** @return BelongsTo<ForumProfile, $this> */
    public function peer(): BelongsTo
    {
        return $this->belongsTo(ForumProfile::class, 'peer_id', 'customer_id');
    }

    public function visibleLastMessage(): ?ForumMessage
    {
        $last = $this->conversation?->lastMessage;

        return $last && (int) $last->id > $this->cleared_before_id ? $last : null;
    }
}
