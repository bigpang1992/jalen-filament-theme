<?php

namespace App\Models\Forum;

use App\Models\Concerns\HasFrontI18n;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ForumThreadType extends Model
{
    use HasFrontI18n;

    protected $table = 'forum_thread_types';

    protected $guarded = [];

    protected $casts = [
        'i18n' => 'array',
    ];

    /** @return BelongsTo<ForumBoard, $this> */
    public function board(): BelongsTo
    {
        return $this->belongsTo(ForumBoard::class, 'board_id');
    }
}
