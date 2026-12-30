<?php

declare(strict_types=1);

namespace App\Support\Shop;

use App\Contracts\AiCs\PrivateFactProvider;
use App\Models\Shop\Order;
use App\Models\Shop\ShopAfterSale;
use App\Support\TableExists;

final class ShopPrivateFactProvider implements PrivateFactProvider
{
    /** @return list<string> */
    public function factsForCustomer(int $customerId): array
    {
        $lines = [];
        $orders = Order::query()
            ->where('customer_id', $customerId)
            ->orderByDesc('id')
            ->limit(5)
            ->get(['id', 'number', 'status', 'total_price', 'created_at']);
        foreach ($orders as $order) {
            $lines[] = '订单 '.$order->number.' 状态 '.$order->status->value.' 金额 '.$order->total_price;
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

        return $lines;
    }
}
