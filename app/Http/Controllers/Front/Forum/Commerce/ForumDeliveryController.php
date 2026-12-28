<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front\Forum\Commerce;

use App\Http\Controllers\Front\Forum\ForumController;
use App\Support\Shop\ShopFulfillment;
use Illuminate\Http\RedirectResponse;

class ForumDeliveryController extends ForumController
{
    public function reveal(string $locale, int $id): RedirectResponse
    {
        ShopFulfillment::reveal($id, (int) $this->profile()->customer_id);

        return back();
    }
}
