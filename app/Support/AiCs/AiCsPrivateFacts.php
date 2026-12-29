<?php

declare(strict_types=1);

namespace App\Support\AiCs;

use App\Models\Forum\ForumProfile;
use App\Models\Shop\Order;
use App\Models\Shop\ShopAfterSale;
use App\Support\AppModules;
use App\Support\Forum\ForumMemberships;
use App\Support\ShopMember;
use App\Support\TableExists;

final class AiCsPrivateFacts
{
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
        $orders = Order::query()
            ->where('customer_id', $customerId)
            ->orderByDesc('id')
            ->limit(5)
            ->get(['id', 'number', 'status', 'total_price', 'created_at']);
        foreach ($orders as $order) {
            $status = $order->status->value;
            $lines[] = '订单 '.$order->number.' 状态 '.$status.' 金额 '.$order->total_price;
        }

        if (TableExists::has('shop_after_sales')) {
            $after = ShopAfterSale::query()
                ->where('customer_id', $customerId)
                ->orderByDesc('id')
                ->limit(5)
                ->get(['id', 'status', 'amount', 'order_id']);
            foreach ($after as $row) {
                $lines[] = '售后 #'.$row->id.' 状态 '.$row->status.' 金额 '.$row->amount;
            }
        }

        if (AppModules::hasForum()) {
            $plan = ForumMemberships::activePlan($customerId);
            $lines[] = $plan ? '当前会员套餐 '.$plan->name : '当前没有有效会员套餐';
            if (TableExists::has('forum_profiles')) {
                $credit = ForumProfile::query()->where('customer_id', $customerId)->value('credit');
                if ($credit !== null) {
                    $lines[] = '论坛积分 '.$credit;
                }
            }
        }

        if ($lines === []) {
            return '当前会员没有可展示的订单或售后记录。';
        }

        return "当前登录会员本人资料：\n".implode("\n", $lines);
    }
}
