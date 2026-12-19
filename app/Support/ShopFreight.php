<?php

namespace App\Support;

use App\Models\Shop\ShopFreightTemplate;
use Illuminate\Support\Facades\Schema;

final class ShopFreight
{
    public static function fee(float $subtotal): float
    {
        if ($subtotal <= 0) {
            return 0.0;
        }

        $template = self::template();
        $freeOver = (float) ($template?->free_over ?? 99);
        $fee = (float) ($template?->fee ?? 8);

        return $subtotal >= $freeOver ? 0.0 : $fee;
    }

    public static function template(): ?ShopFreightTemplate
    {
        if (! Schema::hasTable('shop_freight_templates')) {
            return null;
        }

        return ShopFreightTemplate::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();
    }
}
