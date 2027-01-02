<?php

declare(strict_types=1);

namespace App\Models\Distribution;

use App\Enums\Distribution\TaxFormType;
use App\Models\Shop\Customer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class DistTaxProfile extends Model
{
    protected $table = 'dist_tax_profiles';

    protected $primaryKey = 'customer_id';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'customer_id',
        'tax_form_type',
        'legal_name',
        'tax_id_encrypted',
        'tax_id_last4',
        'country',
        'address',
        'status',
        'verified_at',
        'verified_by',
        'notes',
    ];

    protected $hidden = [
        'tax_id_encrypted',
    ];

    protected $casts = [
        'customer_id' => 'integer',
        'tax_form_type' => TaxFormType::class,
        'tax_id_encrypted' => 'encrypted',
        'verified_at' => 'datetime',
        'verified_by' => 'integer',
    ];

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function maskedTaxId(): string
    {
        $last4 = trim((string) $this->tax_id_last4);

        return $last4 !== '' ? '***-**-'.$last4 : '—';
    }
}
