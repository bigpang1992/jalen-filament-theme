<?php

declare(strict_types=1);

namespace App\Models\Distribution;

use App\Models\Shop\Customer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class DistRelationLog extends Model
{
    protected $table = 'dist_relation_logs';

    public $timestamps = false;

    protected $fillable = [
        'customer_id',
        'from_parent_id',
        'to_parent_id',
        'action',
        'affected_count',
        'admin_user_id',
        'reason',
        'ip',
        'created_at',
    ];

    protected $casts = [
        'customer_id' => 'integer',
        'from_parent_id' => 'integer',
        'to_parent_id' => 'integer',
        'affected_count' => 'integer',
        'admin_user_id' => 'integer',
        'created_at' => 'datetime',
    ];

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    /** @return BelongsTo<Customer, $this> */
    public function fromParent(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'from_parent_id');
    }

    /** @return BelongsTo<Customer, $this> */
    public function toParent(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'to_parent_id');
    }
}
