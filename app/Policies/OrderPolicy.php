<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;

final class OrderPolicy
{
    public function viewAny(mixed $user): bool
    {
        return $user instanceof AdminUser
            && ($user->isSuperAdmin() || $user->hasPermission('shop.view'));
    }

    public function view(mixed $user, Order $order): bool
    {
        if ($user instanceof Customer) {
            return (int) $user->id === (int) $order->customer_id;
        }

        return $user instanceof AdminUser
            && ($user->isSuperAdmin() || $user->hasPermission('shop.view'));
    }

    public function update(mixed $user, Order $order): bool
    {
        return $user instanceof AdminUser
            && ($user->isSuperAdmin() || $user->hasPermission('shop.update'));
    }

    public function delete(mixed $user, Order $order): bool
    {
        return $user instanceof AdminUser
            && ($user->isSuperAdmin() || $user->hasPermission('shop.delete'));
    }
}
