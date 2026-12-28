<?php

namespace App\Models\Forum;

use Illuminate\Database\Eloquent\Model;

class ForumSensitiveWord extends Model
{
    public const BLOCK = 'block';

    public const REPLACE = 'replace';

    public const REVIEW = 'review';

    protected $table = 'forum_sensitive_words';

    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
