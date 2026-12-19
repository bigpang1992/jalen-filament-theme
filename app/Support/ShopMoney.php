<?php

namespace App\Support;

final class ShopMoney
{
    public static function code(): string
    {
        return SiteKind::is(SiteKind::SHOP) ? 'CNY' : 'USD';
    }
}
