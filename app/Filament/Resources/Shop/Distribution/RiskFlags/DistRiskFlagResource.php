<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Distribution\RiskFlags;

use App\Filament\Clusters\Shop\ShopDistributionCluster;
use App\Filament\Concerns\GatesAppModule;
use App\Filament\Resources\Shop\Distribution\RiskFlags\Pages\ManageDistRiskFlags;
use App\Models\Distribution\DistRiskFlag;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Jalen\FilamentTheme\Foundation\Concerns\HasResourcePermissions;
use Jalen\FilamentTheme\Foundation\FoundationConfig;

final class DistRiskFlagResource extends Resource
{
    use GatesAppModule;
    use HasResourcePermissions;

    protected static string $appModule = 'shop';

    protected static string $permissionPrefix = 'shop';

    protected static ?string $model = DistRiskFlag::class;

    protected static ?string $cluster = ShopDistributionCluster::class;

    protected static ?string $slug = 'shop/distribution/risk-flags';

    protected static ?int $navigationSort = 11;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldExclamation;

    public static function getNavigationLabel(): string
    {
        return '风控预警';
    }

    public static function getModelLabel(): string
    {
        return '风控预警';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('order.number')->label('订单号')->placeholder('—'),
                TextColumn::make('customer.name')->label('涉及会员')->searchable(),
                TextColumn::make('rule')->label('规则'),
                TextColumn::make('severity')->label('级别'),
                TextColumn::make('detail')->label('详情')->wrap(),
                TextColumn::make('status')->label('状态'),
                TextColumn::make('created_at')->label('触发时间')->dateTime('Y-m-d H:i'),
            ])
            ->filters([
                SelectFilter::make('status')->label('状态')->options(['open' => '待处理', 'resolved' => '已处理', 'ignored' => '已忽略']),
                SelectFilter::make('severity')->label('级别')->options(['low' => '低', 'medium' => '中', 'high' => '高']),
                SelectFilter::make('rule')->label('规则')->options(['same_phone' => '同手机号', 'same_address' => '同收货地址']),
            ])
            ->recordActions([
                Action::make('resolve')
                    ->label('标记已处理')
                    ->color('success')
                    ->visible(fn (DistRiskFlag $record): bool => static::adminHasPermission('update') && $record->status === 'open')
                    ->action(fn (DistRiskFlag $record) => $record->forceFill([
                        'status' => 'resolved',
                        'resolved_by' => FoundationConfig::authUser()?->getAuthIdentifier(),
                        'resolved_at' => now(),
                    ])->save()),
                Action::make('ignore')
                    ->label('忽略')
                    ->visible(fn (DistRiskFlag $record): bool => static::adminHasPermission('update') && $record->status === 'open')
                    ->action(fn (DistRiskFlag $record) => $record->forceFill([
                        'status' => 'ignored',
                        'resolved_by' => FoundationConfig::authUser()?->getAuthIdentifier(),
                        'resolved_at' => now(),
                    ])->save()),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageDistRiskFlags::route('/')];
    }
}
