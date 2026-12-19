<?php

namespace App\Support;

use App\Models\Shop\Customer;
use Illuminate\Support\Facades\Auth;

final class ShopMember
{
    public static function user(): ?Customer
    {
        $user = Auth::guard('shop')->user();

        return $user instanceof Customer ? $user : null;
    }

    public static function check(): bool
    {
        return self::user() instanceof Customer;
    }

    public static function id(): ?int
    {
        return self::user()?->id;
    }
}
