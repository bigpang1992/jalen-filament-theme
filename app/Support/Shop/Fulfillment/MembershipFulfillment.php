<?php

declare(strict_types=1);

namespace App\Support\Shop\Fulfillment;

use App\Enums\ProductKind;
use App\Models\Forum\ForumMembershipPlan;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\OrderItem;
use App\Models\Shop\Product;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumMemberships;

final class MembershipFulfillment implements FulfillmentStrategy
{
    public function kind(): ProductKind
    {
        return ProductKind::Membership;
    }

    public function reserve(Order $order, OrderItem $item, Product $product): void
    {
        $this->plan($product);
    }

    public function deliver(Customer $customer, OrderItem $item, Product $product, float $paid): string
    {
        $plan = $this->plan($product);
        $membership = ForumMemberships::grant($customer, $plan, $item);

        return $plan->name.' · '.$membership->starts_at->toDateString().' ~ '.$membership->ends_at->toDateString();
    }

    public function revoke(array $itemIds): void
    {
        ForumMemberships::revokeForItems($itemIds);
    }

    private function plan(Product $product): ForumMembershipPlan
    {
        $plan = $product->membershipPlan;
        if (! $plan || ! $plan->is_active) {
            ForumAccess::fail('forum_commerce.error_plan_unavailable');
        }

        return $plan;
    }
}
