<?php

declare(strict_types=1);

namespace App\Support\Forum\Play\Medals;

use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;

final class DigestCountCondition implements MedalCondition
{
    public function measure(ForumProfile $profile): int
    {
        return ForumThread::query()
            ->published()
            ->where('customer_id', $profile->customer_id)
            ->where('is_digest', true)
            ->count();
    }
}
