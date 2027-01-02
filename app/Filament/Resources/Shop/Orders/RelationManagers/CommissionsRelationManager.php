<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Orders\RelationManagers;

use App\Enums\Distribution\CommissionSourceType;
use App\Enums\Distribution\CommissionStatus;
use App\Support\Distribution\DistributionSettings;
use App\Support\TableExists;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

final class CommissionsRelationManager extends RelationManager
{
    protected static string $relationship = 'commissions';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return '分润快照';
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return TableExists::has('dist_order_commissions')
            && (DistributionSettings::isEnabled() || $ownerRecord->getAttribute('dist_referrer_id') !== null);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('id')
            ->columns([
                TextColumn::make('beneficiary.name')->label('受益人'),
                TextColumn::make('source_type')->label('类型')->formatStateUsing(fn ($state): string => $state instanceof CommissionSourceType ? $state->label() : (string) $state),
                TextColumn::make('region.code')->label('区域')->placeholder('—'),
                TextColumn::make('base_amount')->label('计算基数')->money('USD'),
                TextColumn::make('rate')->label('比例')->suffix('%'),
                TextColumn::make('amount')->label('佣金')->money('USD'),
                TextColumn::make('clawed_amount')->label('已冲正')->money('USD'),
                TextColumn::make('status')->label('状态')->formatStateUsing(fn ($state): string => $state instanceof CommissionStatus ? $state->label() : (string) $state),
                TextColumn::make('settle_after_at')->label('可结算时间')->dateTime('Y-m-d H:i')->placeholder('待签收'),
            ]);
    }
}
