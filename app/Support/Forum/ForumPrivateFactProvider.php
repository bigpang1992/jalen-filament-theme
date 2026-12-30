<?php

declare(strict_types=1);

namespace App\Support\Forum;

use App\Contracts\AiCs\PrivateFactProvider;
use App\Models\Forum\ForumProfile;
use App\Support\AppModules;
use App\Support\TableExists;

final class ForumPrivateFactProvider implements PrivateFactProvider
{
    /** @return list<string> */
    public function factsForCustomer(int $customerId): array
    {
        if (! AppModules::hasForum()) {
            return [];
        }

        $plan = ForumMemberships::activePlan($customerId);
        $lines = [$plan ? '当前会员套餐 '.$plan->name : '当前没有有效会员套餐'];
        if (TableExists::has('forum_profiles')) {
            $credit = ForumProfile::query()->where('customer_id', $customerId)->value('credit');
            if ($credit !== null) {
                $lines[] = '论坛积分 '.$credit;
            }
        }

        return $lines;
    }
}
