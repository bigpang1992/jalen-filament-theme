<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Distribution\Commissions;

use App\Enums\Distribution\CommissionSourceType;
use App\Enums\Distribution\CommissionStatus;
use App\Filament\Clusters\Shop\ShopDistributionCluster;
use App\Filament\Concerns\GatesAppModule;
use App\Filament\Resources\Shop\Distribution\Commissions\Pages\ManageDistCommissions;
use App\Models\Distribution\DistOrderCommission;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Jalen\FilamentTheme\Foundation\Concerns\HasResourcePermissions;

final class DistCommissionResource extends Resource
{
    use GatesAppModule;
    use HasResourcePermissions;

    protected static string $appModule = 'shop';

    protected static string $permissionPrefix = 'shop';

    protected static ?string $model = DistOrderCommission::class;

    protected static ?string $cluster = ShopDistributionCluster::class;

    protected static ?string $slug = 'shop/distribution/commissions';

    protected static ?int $navigationSort = 6;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    public static function getNavigationLabel(): string
    {
        return (string) __('distribution.nav.commissions');
    }

    public static function getModelLabel(): string
    {
        return (string) __('distribution.nav.commissions');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('order.number')->label('订单号')->searchable(),
                TextColumn::make('beneficiary.name')->label('受益人')->searchable(),
                TextColumn::make('source_type')->label('类型')->formatStateUsing(fn ($state): string => $state instanceof CommissionSourceType ? $state->label() : (string) $state),
                TextColumn::make('region.code')->label('区域')->placeholder('—'),
                TextColumn::make('base_amount')->label('计算基数')->money('USD'),
                TextColumn::make('rate')->label('比例')->suffix('%'),
                TextColumn::make('amount')->label('佣金')->money('USD'),
                TextColumn::make('clawed_amount')->label('已冲正')->money('USD'),
                TextColumn::make('status')->label('状态')->formatStateUsing(fn ($state): string => $state instanceof CommissionStatus ? $state->label() : (string) $state),
                TextColumn::make('settle_after_at')->label('可结算时间')->dateTime('Y-m-d H:i')->placeholder('待签收'),
            ])
            ->recordActions([
                Action::make('freeze')
                    ->label('风控冻结')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (DistOrderCommission $record): bool => static::adminHasPermission('update') && $record->status === CommissionStatus::Pending)
                    ->action(function (DistOrderCommission $record): void {
                        $record->forceFill(['status' => CommissionStatus::Frozen])->save();
                        Notification::make()->title('该笔佣金已风控冻结，到期不会自动结算')->success()->send();
                    }),
                Action::make('unfreeze')
                    ->label('解除冻结')
                    ->color('success')
                    ->visible(fn (DistOrderCommission $record): bool => static::adminHasPermission('update') && $record->status === CommissionStatus::Frozen)
                    ->action(function (DistOrderCommission $record): void {
                        $record->forceFill(['status' => CommissionStatus::Pending])->save();
                        Notification::make()->title('已解除冻结，恢复正常结算')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageDistCommissions::route('/')];
    }
}
