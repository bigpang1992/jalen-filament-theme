<?php

namespace App\Models\Forum;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ForumConversation extends Model
{
    protected $table = 'forum_conversations';

    protected $guarded = [];

    protected $casts = [
        'user_low_id' => 'integer',
        'user_high_id' => 'integer',
        'last_message_id' => 'integer',
        'last_message_at' => 'datetime',
    ];

    /** @return HasMany<ForumConversationMember, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(ForumConversationMember::class, 'conversation_id');
    }

    /** @return HasMany<ForumMessage, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(ForumMessage::class, 'conversation_id');
    }

    /** @return BelongsTo<ForumMessage, $this> */
    public function lastMessage(): BelongsTo
    {
        return $this->belongsTo(ForumMessage::class, 'last_message_id');
    }

    public function scopeBetween(Builder $query, int $a, int $b): Builder
    {
        return $query->where('user_low_id', min($a, $b))->where('user_high_id', max($a, $b));
    }
}
