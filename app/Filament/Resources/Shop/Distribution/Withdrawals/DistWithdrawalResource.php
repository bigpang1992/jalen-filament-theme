<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Distribution\Withdrawals;

use App\Contracts\Distribution\PayoutGatewayPort;
use App\Enums\Distribution\WithdrawalStatus;
use App\Filament\Clusters\Shop\ShopDistributionCluster;
use App\Filament\Concerns\GatesAppModule;
use App\Filament\Resources\Shop\Distribution\Withdrawals\Pages\ManageDistWithdrawals;
use App\Models\Distribution\DistWithdrawal;
use App\Support\Distribution\DistributionWithdrawalService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Jalen\FilamentTheme\Foundation\Concerns\HasResourcePermissions;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class DistWithdrawalResource extends Resource
{
    use GatesAppModule;
    use HasResourcePermissions;

    protected static string $appModule = 'shop';

    protected static string $permissionPrefix = 'shop';

    protected static ?string $model = DistWithdrawal::class;

    protected static ?string $cluster = ShopDistributionCluster::class;

    protected static ?string $slug = 'shop/distribution/withdrawals';

    protected static ?int $navigationSort = 8;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    public static function getNavigationLabel(): string
    {
        return (string) __('distribution.nav.withdrawals');
    }

    public static function getModelLabel(): string
    {
        return (string) __('distribution.nav.withdrawals');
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
                TextColumn::make('number')->label('单号')->searchable(),
                TextColumn::make('customer.name')->label('会员')->searchable(),
                TextColumn::make('method')->label('方式'),
                TextColumn::make('amount')->label('申请金额')->money('USD'),
                TextColumn::make('fee')->label('手续费')->money('USD'),
                TextColumn::make('net_amount')->label('实付金额')->money('USD'),
                TextColumn::make('status')->label('状态')->formatStateUsing(fn ($state): string => $state instanceof WithdrawalStatus ? $state->label() : (string) $state),
                TextColumn::make('payout_account')->label('收款账号')->limit(32),
            ])
            ->filters([
                SelectFilter::make('status')->label('状态')->options(
                    collect(WithdrawalStatus::cases())->mapWithKeys(fn (WithdrawalStatus $s): array => [$s->value => $s->label()])->all()
                ),
                SelectFilter::make('method')->label('方式')->options([
                    'bank' => 'Bank',
                    'paypal' => 'PayPal',
                    'stripe_connect' => 'Stripe Connect',
                    'wallet' => 'Wallet',
                ]),
            ])
            ->headerActions([
                Action::make('exportPending')
                    ->label('导出待打款 CSV')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->action(function (): StreamedResponse {
                        return response()->streamDownload(static function (): void {
                            $out = fopen('php://output', 'w');
                            if ($out === false) {
                                return;
                            }
                            fputcsv($out, ['number', 'customer_id', 'method', 'amount', 'fee', 'net_amount', 'payout_account', 'status']);
                            DistWithdrawal::query()
                                ->whereIn('status', [WithdrawalStatus::Pending->value, WithdrawalStatus::Approved->value])
                                ->orderBy('id')
                                ->chunkById(200, static function ($rows) use ($out): void {
                                    foreach ($rows as $row) {
                                        fputcsv($out, [
                                            $row->number,
                                            $row->customer_id,
                                            $row->method,
                                            $row->amount,
                                            $row->fee,
                                            $row->net_amount,
                                            $row->payout_account,
                                            $row->status->value,
                                        ]);
                                    }
                                });
                            fclose($out);
                        }, 'distribution-withdrawals-pending.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
                    }),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('通过')
                    ->visible(fn (DistWithdrawal $record): bool => static::adminHasPermission('update') && $record->status === WithdrawalStatus::Pending)
                    ->action(function (DistWithdrawal $record): void {
                        $adminId = FoundationConfig::authUser()?->getAuthIdentifier();
                        DistributionWithdrawalService::approve($record, $adminId ? (int) $adminId : null);
                        Notification::make()->title('审核已通过，待财务打款')->success()->send();
                    }),
                Action::make('pay')
                    ->label('确认打款')
                    ->color('success')
                    ->visible(fn (DistWithdrawal $record): bool => static::adminHasPermission('update') && in_array($record->status, [WithdrawalStatus::Pending, WithdrawalStatus::Approved], true))
                    ->form([TextInput::make('voucher_note')->label('打款凭证/流水号')->required()->maxLength(255)])
                    ->action(function (DistWithdrawal $record, array $data): void {
                        $adminId = FoundationConfig::authUser()?->getAuthIdentifier();
                        $gatewayRef = app(PayoutGatewayPort::class)->payout($record);
                        $note = $gatewayRef !== null && $gatewayRef !== '' ? $gatewayRef : (string) $data['voucher_note'];
                        DistributionWithdrawalService::markPaid($record, $adminId ? (int) $adminId : null, $note);
                        Notification::make()->title('已标记打款完成')->success()->send();
                    }),
                Action::make('reject')
                    ->label('驳回')
                    ->color('danger')
                    ->visible(fn (DistWithdrawal $record): bool => static::adminHasPermission('update') && in_array($record->status, [WithdrawalStatus::Pending, WithdrawalStatus::Approved], true))
                    ->form([TextInput::make('reason')->label('驳回原因')->required()->maxLength(255)])
                    ->action(function (DistWithdrawal $record, array $data): void {
                        $adminId = FoundationConfig::authUser()?->getAuthIdentifier();
                        DistributionWithdrawalService::reject($record, $adminId ? (int) $adminId : null, (string) $data['reason']);
                        Notification::make()->title('已驳回并解冻佣金')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageDistWithdrawals::route('/')];
    }
}
