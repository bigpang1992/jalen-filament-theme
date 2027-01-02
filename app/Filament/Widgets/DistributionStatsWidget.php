<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\Distribution\DividendPoolStatus;
use App\Enums\Distribution\WithdrawalStatus;
use App\Models\Distribution\DistAccount;
use App\Models\Distribution\DistDividendPool;
use App\Models\Distribution\DistRegionAgent;
use App\Models\Distribution\DistRiskFlag;
use App\Models\Distribution\DistWithdrawal;
use App\Support\TableExists;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

final class DistributionStatsWidget extends StatsOverviewWidget
{
    protected static bool $isDiscovered = false;

    protected function getStats(): array
    {
        if (! TableExists::has('dist_accounts')) {
            return [];
        }

        $pending = (float) DistAccount::query()->sum('pending_amount');
        $available = (float) DistAccount::query()->sum('available_amount');
        $dividends = TableExists::has('dist_dividend_pools')
            ? (float) DistDividendPool::query()->where('status', DividendPoolStatus::Distributed->value)->sum('distributed_amount')
            : 0.0;
        $pendingWd = TableExists::has('dist_withdrawals')
            ? DistWithdrawal::query()->whereIn('status', [WithdrawalStatus::Pending->value, WithdrawalStatus::Approved->value])->count()
            : 0;
        $openRisks = TableExists::has('dist_risk_flags')
            ? DistRiskFlag::query()->where('status', 'open')->count()
            : 0;
        $activeRegions = TableExists::has('dist_region_agents')
            ? DistRegionAgent::query()->where('status', 'active')->count()
            : 0;

        return [
            Stat::make('待结算佣金总额', '$'.number_format($pending, 2)),
            Stat::make('可提现佣金总额', '$'.number_format($available, 2)),
            Stat::make('累计已发分红', '$'.number_format($dividends, 2)),
            Stat::make('待处理提现单', (string) $pendingWd),
            Stat::make('生效区域代理', (string) $activeRegions),
            Stat::make('待核查风控预警', (string) $openRisks)->color($openRisks > 0 ? 'danger' : 'success'),
        ];
    }
}
