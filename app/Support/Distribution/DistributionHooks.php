<?php

declare(strict_types=1);

namespace App\Support\Distribution;

use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\OrderItem;
use Throwable;

/**
 * 分销域对纯商城主流程的轻量钩子门面：
 * 未启用或未迁移时立即早返回；失败仅记录异常不阻断主交易。
 */
final class DistributionHooks
{
    public static function afterCustomerRegistered(Customer $customer, ?int $parentId): void
    {
        try {
            DistributionTreeService::bind((int) $customer->id, $parentId, null, '注册绑定');
            if ($parentId === null && DistributionSettings::isEnabled()) {
                $settings = DistributionSettings::current();
                if ($settings->bind_mode === 'register') {
                    $refId = DistributionAttribution::resolveReferrerId();
                    if ($refId !== null && $refId !== (int) $customer->id) {
                        DistributionTreeService::bind((int) $customer->id, $refId, null, '推广链接归因');
                    }
                }
            }
            AgentLevelService::promoteIfAuto($customer);
        } catch (Throwable $e) {
            report($e);
        }
    }

    public static function afterOrderPaid(Order $order): void
    {
        try {
            if (! DistributionSettings::isEnabled()) {
                return;
            }
            $customer = $order->customer;
            if ($customer && $customer->isMember() && $customer->parent_id === null && DistributionSettings::current()->bind_mode === 'first_order') {
                $refId = $order->dist_referrer_id ?: DistributionAttribution::resolveReferrerId();
                if ($refId && (int) $refId !== (int) $customer->id) {
                    DistributionTreeService::bind((int) $customer->id, (int) $refId, null, '首单归因绑定');
                }
            }
            DistributionCommissionService::onOrderPaid($order);
            DistributionRiskService::inspectOrder($order);
        } catch (Throwable $e) {
            report($e);
        }
    }

    public static function afterOrderDelivered(Order $order): void
    {
        try {
            DistributionCommissionService::onOrderDelivered($order);
        } catch (Throwable $e) {
            report($e);
        }
    }

    public static function afterOrderCancelled(Order $order, string $reason = '订单取消/售后退款'): void
    {
        try {
            DistributionCommissionService::reverseOrder($order, $reason);
        } catch (Throwable $e) {
            report($e);
        }
    }

    public static function afterItemRefunded(Order $order, OrderItem $item): void
    {
        try {
            DistributionCommissionService::reverseForItemRefund($order, $item);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
