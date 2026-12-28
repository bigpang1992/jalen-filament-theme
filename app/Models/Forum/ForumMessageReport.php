<?php

namespace App\Models\Forum;

use App\Enums\Forum\ForumMessageReportStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ForumMessageReport extends Model
{
    protected $table = 'forum_message_reports';

    protected $guarded = [];

    protected $casts = [
        'message_id' => 'integer',
        'customer_id' => 'integer',
        'status' => ForumMessageReportStatus::class,
    ];

    /** @return BelongsTo<ForumMessage, $this> */
    public function message(): BelongsTo
    {
        return $this->belongsTo(ForumMessage::class, 'message_id');
    }

    /** @return BelongsTo<ForumProfile, $this> */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(ForumProfile::class, 'customer_id', 'customer_id');
    }

    public function isPending(): bool
    {
        return $this->status === ForumMessageReportStatus::Pending;
    }
}
