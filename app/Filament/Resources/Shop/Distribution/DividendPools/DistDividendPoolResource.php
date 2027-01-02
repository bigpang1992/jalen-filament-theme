<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Distribution\DividendPools;

use App\Enums\Distribution\DividendPoolStatus;
use App\Filament\Clusters\Shop\ShopDistributionCluster;
use App\Filament\Concerns\GatesAppModule;
use App\Filament\Resources\Shop\Distribution\DividendPools\Pages\ManageDistDividendPools;
use App\Models\Distribution\DistDividendAllocation;
use App\Models\Distribution\DistDividendPool;
use App\Support\Distribution\DistributionDividendService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Jalen\FilamentTheme\Foundation\Concerns\HasResourcePermissions;
use Jalen\FilamentTheme\Foundation\FoundationConfig;

final class DistDividendPoolResource extends Resource
{
    use GatesAppModule;
    use HasResourcePermissions;

    protected static string $appModule = 'shop';

    protected static string $permissionPrefix = 'shop';

    protected static ?string $model = DistDividendPool::class;

    protected static ?string $cluster = ShopDistributionCluster::class;

    protected static ?string $slug = 'shop/distribution/dividend-pools';

    protected static ?int $navigationSort = 7;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartPie;

    public static function getNavigationLabel(): string
    {
        return (string) __('distribution.nav.dividend_pools');
    }

    public static function getModelLabel(): string
    {
        return (string) __('distribution.nav.dividend_pools');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('period_key')->label('周期标识')->helperText('例：2027-01 或 2027-Q1')->required()->unique(ignoreRecord: true)->maxLength(32),
            Select::make('period_type')->label('周期类型')->options(['monthly' => '月度', 'quarterly' => '季度'])->default('monthly')->required(),
            TextInput::make('base_amount')->label('分红基数金额 ($)')->numeric()->minValue(0)->required(),
            TextInput::make('pool_rate')->label('计提比例 (%)')->numeric()->minValue(0)->maxValue(50)->required(),
            TextInput::make('adjustment_amount')->label('跨期调整额 ($)')->numeric()->default(0),
            TextInput::make('notes')->label('备注')->maxLength(255)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('period_key')->label('周期')->searchable(),
                TextColumn::make('period_type')->label('类型'),
                TextColumn::make('pool_amount')->label('应发池金额')->money('USD'),
                TextColumn::make('total_weight')->label('总权重'),
                TextColumn::make('allocations_count')->counts('allocations')->label('受益人数'),
                TextColumn::make('distributed_amount')->label('已发放')->money('USD'),
                TextColumn::make('status')->label('状态')->formatStateUsing(fn ($state): string => $state instanceof DividendPoolStatus ? $state->label() : (string) $state),
            ])
            ->recordActions([
                EditAction::make()->visible(fn (DistDividendPool $record): bool => in_array($record->status, [DividendPoolStatus::Draft, DividendPoolStatus::PendingReview], true)),
                Action::make('syncBase')
                    ->label('拉取周期基数')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->visible(fn (DistDividendPool $record): bool => static::adminHasPermission('update') && in_array($record->status, [DividendPoolStatus::Draft, DividendPoolStatus::PendingReview], true))
                    ->action(function (DistDividendPool $record): void {
                        try {
                            $base = DistributionDividendService::periodOrderBase((string) $record->period_key, (string) $record->period_type);
                            $record->forceFill(['base_amount' => $base])->save();
                            Notification::make()->title("已汇总周期已签收订单基数：\${$base}")->success()->send();
                        } catch (\Illuminate\Validation\ValidationException $e) {
                            Notification::make()->title(collect($e->errors())->flatten()->first() ?? '汇总失败')->danger()->send();
                        }
                    }),
                Action::make('calculate')
                    ->label('试算预览')
                    ->icon(Heroicon::OutlinedCalculator)
                    ->visible(fn (DistDividendPool $record): bool => static::adminHasPermission('update') && in_array($record->status, [DividendPoolStatus::Draft, DividendPoolStatus::PendingReview], true))
                    ->action(function (DistDividendPool $record): void {
                        $pool = DistributionDividendService::calculatePool($record);
                        Notification::make()->title("试算完成：池金额 \${$pool->pool_amount}，总权重 {$pool->total_weight}")->success()->send();
                    }),
                Action::make('allocations')
                    ->label('明细')
                    ->icon(Heroicon::OutlinedListBullet)
                    ->modalHeading('分红池分配明细')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('关闭')
                    ->schema(static function (DistDividendPool $record): array {
                        $rows = $record->allocations()->with(['customer', 'agentLevel'])->orderByDesc('amount')->get();
                        if ($rows->isEmpty()) {
                            return [Placeholder::make('empty')->hiddenLabel()->content('暂无明细，请先点击「试算预览」')];
                        }
                        $lines = $rows->map(static function (DistDividendAllocation $a): string {
                            $name = e((string) ($a->customer->name ?? ('#'.$a->customer_id)));
                            $level = e((string) ($a->agentLevel->name ?? '—'));

                            return "<li>#{$a->customer_id} {$name} · {$level} · 权重 {$a->weight} · <strong>\${$a->amount}</strong> ({$a->status})</li>";
                        })->implode('');

                        return [Placeholder::make('list')->hiddenLabel()->content(new HtmlString('<ul>'.$lines.'</ul>'))];
                    }),
                Action::make('distribute')
                    ->label('审核并发放')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (DistDividendPool $record): bool => static::adminHasPermission('update') && $record->status === DividendPoolStatus::PendingReview)
                    ->action(function (DistDividendPool $record): void {
                        $adminId = FoundationConfig::authUser()?->getAuthIdentifier();
                        $pool = DistributionDividendService::distributePool($record, $adminId ? (int) $adminId : null);
                        Notification::make()->title("发放完成：\${$pool->distributed_amount}")->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageDistDividendPools::route('/')];
    }
}
