<?php

declare(strict_types=1);

namespace App\Models\Distribution;

use App\Models\Shop\Customer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class DistMemberStat extends Model
{
    protected $table = 'dist_member_stats';

    protected $primaryKey = 'customer_id';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'customer_id',
        'direct_count',
        'team_count',
        'personal_sales',
        'team_sales',
    ];

    protected $casts = [
        'customer_id' => 'integer',
        'direct_count' => 'integer',
        'team_count' => 'integer',
        'personal_sales' => 'float',
        'team_sales' => 'float',
    ];

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }
}
