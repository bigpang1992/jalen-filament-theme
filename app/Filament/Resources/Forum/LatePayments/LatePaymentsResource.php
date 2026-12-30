<?php

declare(strict_types=1);

namespace App\Filament\Resources\Forum\LatePayments;

use App\Enums\Shop\PaymentIntentStatus;
use App\Filament\Clusters\Forum\ForumCommerceCluster;
use App\Filament\Resources\Forum\LatePayments\Pages\ManageLatePayments;
use App\Filament\Support\ForumCommerceAdmin;
use App\Filament\Support\ForumExtensionResource;
use App\Models\Shop\ShopPaymentIntent;
use App\Support\Shop\Payment\LatePayments;
use App\Support\Shop\Payment\PaymentRegistry;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Jalen\FilamentTheme\Foundation\FoundationConfig;

class LatePaymentsResource extends ForumExtensionResource
{
    protected static string $labelKey = 'forum_common.late_payments';

    protected static ?string $model = ShopPaymentIntent::class;

    protected static ?string $slug = 'forum/late-payments';

    protected static ?string $cluster = ForumCommerceCluster::class;

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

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

    public static function getNavigationBadge(): ?string
    {
        $count = once(fn (): int => ShopPaymentIntent::query()->where('status', PaymentIntentStatus::Unapplied->value)->count());

        return $count > 0 ? (string) $count : null;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereIn('status', PaymentIntentStatus::late())
            ->with(['order:id,number,customer_id', 'order.customer:id,email', 'order.customer.walletAccount:customer_id,wallet_debt']);
    }

    public static function table(Table $table): Table
    {
        $statuses = [];
        foreach (PaymentIntentStatus::late() as $status) {
            $statuses[$status] = PaymentIntentStatus::from($status)->getLabel();
        }

        return $table
            ->columns([
                ForumCommerceAdmin::column('order.number', 'order')->searchable(),
                TextColumn::make('order.customer.email')->label(__('forum_common.late_payment_buyer'))->searchable()->wrap(),
                TextColumn::make('order.customer.walletAccount.wallet_debt')
                    ->label(__('forum_common.late_payment_debt'))
                    ->formatStateUsing(fn (mixed $state): string => number_format((float) $state, 2))
                    ->placeholder('0.00'),
                TextColumn::make('channel')->label(__('forum_common.late_payment_channel'))
                    ->formatStateUsing(fn (string $state): string => PaymentRegistry::label($state) ?? $state),
                TextColumn::make('amount')->label(__('forum_common.late_payment_amount'))
                    ->formatStateUsing(fn (ShopPaymentIntent $record): string => number_format($record->amount, 2).' '.$record->currency)->sortable(),
                TextColumn::make('transaction_id')->label(__('forum_common.late_payment_transaction'))->searchable()->copyable()
                    ->limit(16)->tooltip(fn (ShopPaymentIntent $record): ?string => $record->transaction_id),
                ForumCommerceAdmin::column('status')->badge(),
                TextColumn::make('paid_at')->label(__('forum_common.late_payment_paid_at'))->dateTime('Y-m-d H:i')->sortable()->wrap(),
            ])
            ->filters([
                SelectFilter::make('status')->label(ForumCommerceAdmin::label('col_status'))->options($statuses),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([self::refundAction()]);
    }

    private static function refundAction(): Action
    {
        $allowed = fn (): bool => (bool) FoundationConfig::authUser()?->hasPermission('forum.update');

        return Action::make('mark_refunded')
            ->label(__('forum_common.late_payment_mark'))
            ->icon('heroicon-o-check-circle')
            ->requiresConfirmation()
            ->modalDescription(__('forum_common.late_payment_mark_hint'))
            ->authorize($allowed)
            ->visible(fn (ShopPaymentIntent $record): bool => in_array($record->status, [PaymentIntentStatus::Unapplied, PaymentIntentStatus::Credited], true) && $allowed())
            ->action(function (ShopPaymentIntent $record) use ($allowed): void {
                abort_unless($allowed(), 403);
                $ok = LatePayments::markRefunded($record);
                Notification::make()
                    ->title(__('forum_common.'.($ok ? 'late_payment_marked' : 'late_payment_handled')))
                    ->status($ok ? 'success' : 'warning')
                    ->send();
            });
    }

    public static function getPages(): array
    {
        return ['index' => ManageLatePayments::route('/')];
    }
}
