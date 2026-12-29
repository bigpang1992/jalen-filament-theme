<?php

namespace App\Filament\Resources\Shop\Orders\Pages;

use App\Enums\OrderStatus;
use App\Filament\Resources\Shop\Orders\OrderResource;
use App\Models\Shop\Order;
use App\Support\Shop\ShopCsv;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Pages\Concerns\ExposesTableToWidgets;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListOrders extends ListRecords
{
    use ExposesTableToWidgets;

    protected static string $resource = OrderResource::class;

    protected function getActions(): array
    {
        return [
            Action::make('export')
                ->label(__('admin.actions.export_orders'))
                ->action(fn (): StreamedResponse => $this->exportCsv()),
            CreateAction::make(),
        ];
    }

    private function exportCsv(): StreamedResponse
    {
        $filename = 'shop-orders-'.now()->format('Ymd-His').'.csv';
        $query = $this->getFilteredSortedTableQuery() ?? Order::query()->latest('id');

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['number', 'status', 'total_price', 'payment_method', 'paid_at', 'receiver_name', 'receiver_phone', 'created_at']);
            (clone $query)->reorder()->orderBy('id')->chunkById(200, function ($orders) use ($out): void {
                foreach ($orders as $order) {
                    if (! $order instanceof Order) {
                        continue;
                    }
                    fputcsv($out, ShopCsv::row([
                        $order->number,
                        $order->status->value,
                        $order->total_price,
                        $order->payment_method,
                        $order->paid_at ? Carbon::parse($order->paid_at)->toDateTimeString() : null,
                        $order->receiver_name,
                        $order->receiver_phone,
                        optional($order->created_at)?->toDateTimeString(),
                    ]));
                }
            });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    protected function getHeaderWidgets(): array
    {
        return OrderResource::getWidgets();
    }

    public function getTabs(): array
    {
        return [
            null => Tab::make(__('admin.filters.all'))
                ->badge(static fn (): int => Order::query()->count())
                ->lazyLoadedBadge(),
            'new' => Tab::make(OrderStatus::New->getLabel())
                ->badge(static fn (): int => Order::query()->where('status', OrderStatus::New)->count())
                ->badgeColor(OrderStatus::New->getColor())
                ->lazyLoadedBadge()
                ->query(fn ($query) => $query->where('status', OrderStatus::New)),
            'processing' => Tab::make(OrderStatus::Processing->getLabel())
                ->badge(static fn (): int => Order::query()->where('status', OrderStatus::Processing)->count())
                ->badgeColor(OrderStatus::Processing->getColor())
                ->lazyLoadedBadge()
                ->query(fn ($query) => $query->where('status', OrderStatus::Processing)),
            'shipped' => Tab::make(OrderStatus::Shipped->getLabel())
                ->badge(static fn (): int => Order::query()->where('status', OrderStatus::Shipped)->count())
                ->badgeColor(OrderStatus::Shipped->getColor())
                ->lazyLoadedBadge()
                ->query(fn ($query) => $query->where('status', OrderStatus::Shipped)),
            'delivered' => Tab::make(OrderStatus::Delivered->getLabel())
                ->badge(static fn (): int => Order::query()->where('status', OrderStatus::Delivered)->count())
                ->badgeColor(OrderStatus::Delivered->getColor())
                ->lazyLoadedBadge()
                ->query(fn ($query) => $query->where('status', OrderStatus::Delivered)),
            'cancelled' => Tab::make(OrderStatus::Cancelled->getLabel())
                ->badge(static fn (): int => Order::query()->where('status', OrderStatus::Cancelled)->count())
                ->badgeColor(OrderStatus::Cancelled->getColor())
                ->lazyLoadedBadge()
                ->query(fn ($query) => $query->where('status', OrderStatus::Cancelled)),
        ];
    }
}
