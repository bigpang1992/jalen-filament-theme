<?php

namespace App\Filament\Widgets;

use App\Enums\EmploymentType;
use App\Filament\DemoIconAlias;
use App\Models\HR\Department;
use App\Models\HR\Employee;
use Filament\Support\Facades\FilamentIcon;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class WorkforceInsightsStats extends BaseWidget
{
    protected ?string $pollingInterval = null;

    protected static ?int $sort = 8;

    protected function getStats(): array
    {
        $activeEmployees = Employee::where('is_active', true)->get();
        $allEmployees = Employee::withTrashed()->get();
        $totalActive = $activeEmployees->count();

        $avgTenure = $activeEmployees
            ->avg(fn (Employee $e) => $e->hire_date->diffInMonths(now()) / 12);
        $avgTenure = $avgTenure !== null ? round($avgTenure, 1) : 0;

        $inactiveCount = $allEmployees->where('is_active', false)->count();
        $totalCount = $allEmployees->count();
        $turnoverRate = $totalCount > 0
            ? round(($inactiveCount / $totalCount) * 100, 1)
            : 0;

        $headcountLimit = (int) Department::where('is_active', true)->sum('headcount_limit');
        $openCapacity = max(0, $headcountLimit - $totalActive);

        $contractorCount = $activeEmployees->where('employment_type', EmploymentType::Contractor)->count();
        $contractorRatio = $totalActive > 0
            ? round(($contractorCount / $totalActive) * 100, 1)
            : 0;

        return [
            Stat::make(__('admin.stats.avg_tenure'), $avgTenure.' '.__('admin.suffixes.years'))
                ->description(__('admin.stats_desc.active_employees', ['count' => $totalActive]))
                ->descriptionIcon(FilamentIcon::resolve(DemoIconAlias::WIDGETS_WORKFORCE_TENURE) ?? Heroicon::Clock)
                ->color('primary'),
            Stat::make(__('admin.stats.turnover_rate'), $turnoverRate.'%')
                ->description(__('admin.stats_desc.turnover', ['inactive' => $inactiveCount, 'total' => $totalCount]))
                ->descriptionIcon(FilamentIcon::resolve(DemoIconAlias::WIDGETS_WORKFORCE_TURNOVER) ?? Heroicon::ArrowRightOnRectangle)
                ->color($turnoverRate > 20 ? 'danger' : 'warning'),
            Stat::make(__('admin.stats.open_capacity'), (string) $openCapacity)
                ->description(__('admin.stats_desc.capacity', ['limit' => $headcountLimit, 'used' => $totalActive]))
                ->descriptionIcon(FilamentIcon::resolve(DemoIconAlias::WIDGETS_WORKFORCE_CAPACITY) ?? Heroicon::UserPlus)
                ->color($openCapacity > 0 ? 'success' : 'gray'),
            Stat::make(__('admin.stats.contractor_ratio'), $contractorRatio.'%')
                ->description(__('admin.stats_desc.contractors', ['count' => $contractorCount]))
                ->descriptionIcon(FilamentIcon::resolve(DemoIconAlias::WIDGETS_WORKFORCE_CONTRACTORS) ?? Heroicon::Briefcase)
                ->color('info'),
        ];
    }
}
