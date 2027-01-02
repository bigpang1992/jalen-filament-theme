<?php

declare(strict_types=1);

namespace App\Models\Distribution;

use Illuminate\Database\Eloquent\Model;

final class DistTreePath extends Model
{
    protected $table = 'dist_tree_paths';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'ancestor_id',
        'descendant_id',
        'depth',
    ];

    protected $casts = [
        'ancestor_id' => 'integer',
        'descendant_id' => 'integer',
        'depth' => 'integer',
    ];
}
