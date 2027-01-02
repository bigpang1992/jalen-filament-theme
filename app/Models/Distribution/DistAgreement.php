<?php

declare(strict_types=1);

namespace App\Models\Distribution;

use App\Models\Shop\Customer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class DistAgreement extends Model
{
    protected $table = 'dist_agreements';

    protected $primaryKey = 'customer_id';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'customer_id',
        'version',
        'agreed_at',
        'ip',
    ];

    protected $casts = [
        'customer_id' => 'integer',
        'agreed_at' => 'datetime',
    ];

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }
}
