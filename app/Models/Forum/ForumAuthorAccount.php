<?php

declare(strict_types=1);

namespace App\Models\Forum;

use Illuminate\Database\Eloquent\Model;

final class ForumAuthorAccount extends Model
{
    protected $table = 'forum_author_accounts';

    protected $primaryKey = 'customer_id';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'customer_id',
        'income_debt',
    ];

    protected $casts = [
        'income_debt' => 'float',
    ];
}
