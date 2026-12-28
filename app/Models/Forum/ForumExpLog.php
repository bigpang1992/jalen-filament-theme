<?php

namespace App\Models\Forum;

use Illuminate\Database\Eloquent\Model;

class ForumExpLog extends Model
{
    protected $table = 'forum_exp_logs';

    protected $guarded = [];

    protected $casts = [
        'delta' => 'integer',
    ];
}
