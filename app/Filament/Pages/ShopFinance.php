<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\OrderStatus;
use App\Filament\Clusters\Shop\ShopFulfillmentCluster;
use App\Filament\Concerns\GatesDemoDashboard;
use App\Models\Shop\Order;
use App\Models\Shop\Product;
use App\Models\Shop\ShopAfterSale;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class ShopFinance extends Page
{
    use GatesDemoDashboard;

    protected static string $demoGroupKey = 'shop';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $slug = 'shop/finance';

    protected static ?string $cluster = ShopFulfillmentCluster::class;

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.shop-finance';

    public static function getNavigationLabel(): string
    {
        return __('admin.nav.shop_finance');
    }

    public function getTitle(): string|Htmlable
    {
        return __('admin.nav.shop_finance');
    }

    /**
     * @return array<string, float|int>
     */
    public function stats(): array
    {
        $paid = (float) Order::query()->whereNotNull('paid_at')->sum('total_price');
        $cod = (float) Order::query()
            ->whereNull('paid_at')
            ->where('status', '!=', OrderStatus::Cancelled)
            ->where(function ($query): void {
                $query->where('payment_method', 'cash_on_delivery')->orWhereNull('payment_method');
            })
            ->sum('total_price');
        $refund = (float) ShopAfterSale::query()->where('status', 'approved')->sum('amount');
        $orders = Order::query()->count();
        $activeOrders = Order::query()->where('status', '!=', OrderStatus::Cancelled)->count();
        $totalFlow = $paid + $cod + $refund;
        $net = $paid - $refund;
        $avgOrder = $activeOrders > 0 ? ($paid + $cod) / $activeOrders : 0.0;
        $refundRate = $paid > 0 ? min(100.0, ($refund / $paid) * 100) : 0.0;

        return [
            'paid' => $paid,
            'cod' => $cod,
            'refund' => $refund,
            'orders' => $orders,
            'net' => $net,
            'avg_order' => $avgOrder,
            'refund_rate' => $refundRate,
            'paid_pct' => $totalFlow > 0 ? ($paid / $totalFlow) * 100 : 0.0,
            'cod_pct' => $totalFlow > 0 ? ($cod / $totalFlow) * 100 : 0.0,
            'refund_pct' => $totalFlow > 0 ? ($refund / $totalFlow) * 100 : 0.0,
        ];
    }

    /**
     * @return Collection<int, Product>
     */
    public function topViewed(): Collection
    {
        if (! Schema::hasColumn('products', 'view_count')) {
            return collect();
        }

        return Product::query()
            ->orderByDesc('view_count')
            ->limit(8)
            ->get(['id', 'name', 'view_count', 'sales_count']);
    }
}
