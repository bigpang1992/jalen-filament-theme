<?php

namespace App\Filament\Widgets;

use App\Models\Shop\Customer;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Carbon;

class CustomerSegmentsChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected ?string $pollingInterval = null;

    protected ?string $heading = '客户分层';

    protected static ?int $sort = 5;

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $startDate = filled($this->pageFilters['startDate'] ?? null)
            ? Carbon::parse($this->pageFilters['startDate'])
            : null;
        $endDate = filled($this->pageFilters['endDate'] ?? null)
            ? Carbon::parse($this->pageFilters['endDate'])
            : null;
        $orderStatuses = $this->pageFilters['orderStatuses'] ?? null;

        $customers = Customer::withCount(['orders' => function ($query) use ($startDate, $endDate, $orderStatuses): void {
            $query->when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))
                ->when($endDate, fn ($q) => $q->where('created_at', '<=', $endDate))
                ->when(filled($orderStatuses), fn ($q) => $q->whereIn('status', $orderStatuses));
        }])->get();

        $segments = [
            '一次性（1）' => 0,
            '偶尔（2-3）' => 0,
            '常客（4-9）' => 0,
            'VIP（10+）' => 0,
        ];

        foreach ($customers as $customer) {
            $count = $customer->orders_count;

            if ($count <= 0) {
                continue;
            }

            if ($count === 1) {
                $segments['一次性（1）']++;
            } elseif ($count <= 3) {
                $segments['偶尔（2-3）']++;
            } elseif ($count <= 9) {
                $segments['常客（4-9）']++;
            } else {
                $segments['VIP（10+）']++;
            }
        }

        return [
            'datasets' => [
                [
                    'label' => '客户',
                    'data' => array_values($segments),
                    'backgroundColor' => [
                        '#9ca3af',
                        '#3b82f6',
                        '#22c55e',
                        '#f59e0b',
                    ],
                ],
            ],
            'labels' => array_keys($segments),
        ];
    }
}
