<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Models\Forum\ForumThread;
use App\Models\Forum\ForumThreadPurchase;
use App\Models\Shop\ShopDigitalDelivery;
use App\Support\AppModules;
use App\Support\Forum\ForumPaidThreads;
use App\Support\Shop\ShopFulfillment;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Jalen\FilamentTheme\Foundation\FoundationConfig;

final class ForumCommerceAdmin
{
    public static function label(string $key): string
    {
        return (string) __('forum_commerce.'.$key);
    }

    public static function column(string $name, ?string $label = null): TextColumn
    {
        return TextColumn::make($name)->label(self::label('col_'.($label ?? $name)));
    }

    /** @return list<Action> 可挂到帖子表或购买记录表。 */
    public static function threadActions(): array
    {
        return [self::listingAction(), self::repriceAction()];
    }

    public static function listingAction(): Action
    {
        return Action::make('paid_listing')
            ->label(fn (Model $record): string => self::label(self::threadOf($record)?->paid_unlisted ? 'relist' : 'unlist'))
            ->icon('heroicon-o-eye-slash')
            ->color('warning')
            ->requiresConfirmation()
            ->authorize(fn (): bool => self::allowed('forum.update'))
            ->visible(fn (Model $record): bool => self::canManage($record))
            ->action(fn (Model $record) => self::run($record, fn (ForumThread $thread) => ForumPaidThreads::setListed($thread, (bool) $thread->paid_unlisted)));
    }

    public static function repriceAction(): Action
    {
        return Action::make('paid_reprice')
            ->label(self::label('reprice'))
            ->icon('heroicon-o-currency-yen')
            ->authorize(fn (): bool => self::allowed('forum.update'))
            ->visible(fn (Model $record): bool => self::canManage($record))
            ->fillForm(fn (Model $record): array => ['price' => self::threadOf($record)?->price])
            ->schema([
                TextInput::make('price')
                    ->label(self::label('price'))
                    ->numeric()
                    ->minValue(0.01)
                    ->maxValue(ForumPaidThreads::maxPrice())
                    ->required(),
            ])
            ->action(fn (Model $record, array $data) => self::run($record, fn (ForumThread $thread) => ForumPaidThreads::reprice($thread, (float) $data['price'])));
    }

    /** @param  (Closure(): bool)|null  $authorize */
    public static function retryDeliveryAction(?Closure $authorize = null): Action
    {
        $authorize ??= fn (): bool => self::allowed('forum.update');

        return Action::make('retry_delivery')
            ->label(self::label('retry_delivery'))
            ->icon('heroicon-o-arrow-path')
            ->requiresConfirmation()
            ->authorize($authorize)
            ->visible(fn (ShopDigitalDelivery $record): bool => AppModules::hasForum()
                && $record->isFailed() && $record->revoked_at === null && $authorize())
            ->action(function (ShopDigitalDelivery $record) use ($authorize): void {
                abort_unless(AppModules::hasForum() && $authorize(), 403);
                $ok = ShopFulfillment::retry($record);
                Notification::make()
                    ->title(self::label($ok ? 'retry_ok' : 'retry_failed'))
                    ->status($ok ? 'success' : 'danger')
                    ->send();
            });
    }

    /** @return list<TextColumn> */
    public static function deliveryColumns(): array
    {
        return [
            self::column('title')->limit(30)->searchable(),
            self::column('kind')->formatStateUsing(fn (string $state): string => ForumAdmin::label('kind_'.$state)),
            self::column('status')->badge(),
            self::column('attempts'),
            self::column('error')->limit(40)->placeholder('-'),
            self::column('viewed_at')->dateTime('Y-m-d H:i')->placeholder('-'),
            self::column('revoked_at')->dateTime('Y-m-d H:i')->placeholder('-'),
        ];
    }

    private static function canManage(Model $record): bool
    {
        $thread = self::threadOf($record);

        return AppModules::hasForum() && $thread !== null && $thread->isPaid()
            && $thread->status !== ForumThread::DELETED && self::allowed('forum.update');
    }

    private static function run(Model $record, Closure $change): void
    {
        abort_unless(AppModules::hasForum() && self::allowed('forum.update'), 403);
        $thread = self::threadOf($record) ?? abort(404);

        try {
            $change($thread);
            Notification::make()->title(ForumAdmin::label('done'))->success()->send();
        } catch (ValidationException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    private static function threadOf(Model $record): ?ForumThread
    {
        return match (true) {
            $record instanceof ForumThread => $record,
            $record instanceof ForumThreadPurchase => $record->thread,
            default => null,
        };
    }

    private static function allowed(string $permission): bool
    {
        return (bool) FoundationConfig::authUser()?->hasPermission($permission);
    }
}
