<?php

declare(strict_types=1);

namespace App\Support\Forum;

use App\Contracts\ForumIdentityStatusPort;
use App\Models\Forum\ForumProfile;
use App\Models\Shop\Customer;
use App\Support\AppModules;

final class ForumIdentityStatusService implements ForumIdentityStatusPort
{
    public function assertCanReview(Customer $customer): void
    {
        if (! $customer->isMember()) {
            return;
        }
        $profile = ForumProfiles::for($customer);
        if ($profile->isBanned()) {
            ForumAccess::deny('banned');
        }
        if ($profile->isMuted()) {
            ForumAccess::deny('muted');
        }
    }

    /**
     * @param  list<int>  $customerIds
     * @return array<int, string>
     */
    public function usernamesByCustomerIds(array $customerIds): array
    {
        if (! AppModules::hasForum() || $customerIds === []) {
            return [];
        }

        return ForumProfile::query()
            ->whereIn('customer_id', $customerIds)
            ->pluck('username', 'customer_id')
            ->all();
    }
}
