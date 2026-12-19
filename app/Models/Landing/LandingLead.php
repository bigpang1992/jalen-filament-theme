<?php

namespace App\Models\Landing;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LandingLead extends Model
{
    protected $table = 'landing_leads';

    protected $guarded = [];

    /** @return BelongsTo<LandingPage, $this> */
    public function page(): BelongsTo
    {
        return $this->belongsTo(LandingPage::class, 'landing_page_id');
    }
}
