<?php

declare(strict_types=1);

namespace App\Contracts\AiCs;

/**
 * AI 客服登录会员私有事实适配器契约：各业务域自行提供本人脱敏摘要。
 */
interface PrivateFactProvider
{
    /**
     * @return list<string>
     */
    public function factsForCustomer(int $customerId): array;
}
