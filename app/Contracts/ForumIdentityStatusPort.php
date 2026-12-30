<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Shop\Customer;

/**
 * 商城评价等场景查询会员社区状态与展示名的只读防腐端口。
 */
interface ForumIdentityStatusPort
{
    public function assertCanReview(Customer $customer): void;

    /**
     * @param  list<int>  $customerIds
     * @return array<int, string>
     */
    public function usernamesByCustomerIds(array $customerIds): array;
}
