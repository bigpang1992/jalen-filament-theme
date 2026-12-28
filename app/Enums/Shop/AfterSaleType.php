<?php

declare(strict_types=1);

namespace App\Enums\Shop;

enum AfterSaleType: string
{
    case Refund = 'refund';
    case Return = 'return';
}
