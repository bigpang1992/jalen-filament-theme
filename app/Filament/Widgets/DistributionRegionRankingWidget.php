<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\Distribution\CommissionSourceType;
use App\Enums\Distribution\CommissionStatus;
use App\Models\Distribution\DistOrderCommission;
use App\Support\TableExists;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

final class DistributionRegionRankingWidget extends TableWidget
{
    protected static bool $isDiscovered = false;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = '美国区域代理分润排行 (TOP 10)';

    public function table(Table $table): Table
    {
        return $table
            ->paginated(false)
            ->query(fn (): Builder => $this->rankingQuery())
            ->columns([
                TextColumn::make('region.code')->label('区域编码'),
                TextColumn::make('region.name')->label('区域名称'),
                TextColumn::make('region.state_code')->label('州'),
                TextColumn::make('orders_cnt')->label('分润单数'),
                TextColumn::make('total_commission')->label('累计区域佣金')->money('USD'),
            ]);
    }

    /** @return Builder<DistOrderCommission> */
    private function rankingQuery(): Builder
    {
        if (! TableExists::has('dist_order_commissions')) {
            return DistOrderCommission::query()->whereRaw('1 = 0');
        }

        return DistOrderCommission::query()
            ->with('region')
            ->selectRaw('MIN(id) as id, region_id, COUNT(*) as orders_cnt, SUM(amount - clawed_amount) as total_commission')
            ->where('source_type', CommissionSourceType::Region->value)
            ->whereNotNull('region_id')
            ->whereIn('status', [CommissionStatus::Pending->value, CommissionStatus::Frozen->value, CommissionStatus::Settled->value])
            ->groupBy('region_id')
            ->orderByDesc('total_commission')
            ->limit(10);
    }
}
