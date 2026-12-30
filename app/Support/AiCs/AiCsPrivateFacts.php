<?php

declare(strict_types=1);

namespace App\Support\AiCs;

use App\Contracts\AiCs\PrivateFactProvider;
use App\Support\AppModules;
use App\Support\ShopMember;

final class AiCsPrivateFacts
{
    public const PROVIDER_TAG = 'aics.private_facts';

    public static function asksPrivateLookup(string $question): bool
    {
        return preg_match('/订单|物流|售后|快递|发货|运单|到哪|派送|会员|积分|套餐|order|shipping|refund|tracking|delivery|membership|credit/iu', $question) === 1;
    }

    public static function forQuestion(string $question): string
    {
        if (! AppModules::hasStorefront() || ! AiCsSettings::allowOrderLookup() || ! self::asksPrivateLookup($question)) {
            return '';
        }
        $customerId = ShopMember::id();
        if ($customerId === null) {
            return '访客未登录，不能查询任何订单或售后。请提示登录后再查本人订单。';
        }

        $lines = [];
        /** @var iterable<PrivateFactProvider> $providers */
        $providers = app()->tagged(self::PROVIDER_TAG);
        foreach ($providers as $provider) {
            array_push($lines, ...$provider->factsForCustomer($customerId));
        }

        if ($lines === []) {
            return '当前会员没有可展示的订单或售后记录。';
        }

        return "当前登录会员本人资料：\n".implode("\n", $lines);
    }
}
