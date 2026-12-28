<?php

namespace App\Models\Forum;

use Illuminate\Database\Eloquent\Model;

class ForumSetting extends Model
{
    protected $table = 'forum_settings';

    protected $guarded = [];

    protected $casts = [
        'data' => 'array',
    ];
}
