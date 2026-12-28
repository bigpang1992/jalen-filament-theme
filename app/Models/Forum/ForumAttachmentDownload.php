<?php

namespace App\Models\Forum;

use App\Models\Shop\Customer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ForumAttachmentDownload extends Model
{
    protected $table = 'forum_attachment_downloads';

    protected $guarded = [];

    protected $casts = [
        'attachment_id' => 'integer',
        'customer_id' => 'integer',
        'credits' => 'integer',
    ];

    /** @return BelongsTo<ForumAttachment, $this> */
    public function attachment(): BelongsTo
    {
        return $this->belongsTo(ForumAttachment::class, 'attachment_id');
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }
}
