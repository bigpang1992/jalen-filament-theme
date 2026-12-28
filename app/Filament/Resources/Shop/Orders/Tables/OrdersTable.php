<?php

namespace App\Filament\Resources\Shop\Orders\Tables;

use App\Enums\OrderStatus;
use App\Filament\DemoIconAlias;
use App\Models\Shop\Order;
use App\Support\Shop\ShopGroupJoin;
use App\Support\ShopCheckout;
use App\Support\ShopMoney;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Facades\FilamentIcon;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('group'))
            ->columns([
                TextColumn::make('number')
                    ->label(__('admin.fields.number'))
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->weight(FontWeight::Medium),
                TextColumn::make('customer.name')
                    ->label(__('admin.fields.customer'))
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('status')
                    ->label(__('admin.fields.status'))
                    ->badge(),
                TextColumn::make('total_price')
                    ->label(__('admin.fields.total_price'))
                    ->money(ShopMoney::code())
                    ->alignEnd()
                    ->searchable()
                    ->sortable()
                    ->summarize(Sum::make()->money(ShopMoney::code())),
                TextColumn::make('shipping_price')
                    ->label(__('admin.fields.shipping_price'))
                    ->money(ShopMoney::code())
                    ->alignEnd()
                    ->searchable()
                    ->sortable()
                    ->toggleable()
                    ->summarize(Sum::make()->money(ShopMoney::code())),
                TextColumn::make('invoice_title')
                    ->label(__('admin.fields.invoice_title'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->label(__('admin.fields.ordered_at'))
                    ->date()
                    ->sortable()
                    ->toggleable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                TrashedFilter::make(),

                Filter::make('created_at')
                    ->label(__('admin.fields.ordered_at'))
                    ->form([
                        DatePicker::make('created_from')
                            ->label(__('admin.fields.created_from'))
                            ->placeholder(fn ($state): string => 'Dec 18, ' . now()->subYear()->format('Y')),
                        DatePicker::make('created_until')
                            ->label(__('admin.fields.created_until'))
                            ->placeholder(fn ($state): string => now()->format('M d, Y')),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['created_from'] ?? null,
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['created_until'] ?? null,
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['created_from'] ?? null) {
                            $indicators['created_from'] = __('admin.filters.order_from', [
                                'date' => Carbon::parse($data['created_from'])->toFormattedDateString(),
                            ]);
                        }
                        if ($data['created_until'] ?? null) {
                            $indicators['created_until'] = __('admin.filters.order_until', [
                                'date' => Carbon::parse($data['created_until'])->toFormattedDateString(),
                            ]);
                        }

                        return $indicators;
                    }),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('process')
                        ->label(__('admin.actions.process'))
                        ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_SHOP_ORDERS_ACTIONS_PROCESS) ?? Heroicon::ArrowPath)
                        ->color('warning')
                        ->visible(fn (Order $record): bool => $record->status === OrderStatus::New)
                        ->action(function (Order $record): void {
                            $record->update(['status' => OrderStatus::Processing]);

                            Notification::make()
                                ->title(__('admin.notifications.order_processing'))
                                ->success()
                                ->send();
                        }),
                    Action::make('ready_pickup')
                        ->label(__('admin.actions.ready_pickup'))
                        ->icon(Heroicon::OutlinedBuildingStorefront)
                        ->color('success')
                        ->visible(fn (Order $record): bool => $record->status === OrderStatus::Processing && $record->isPickup() && ! ShopGroupJoin::blocksShipping($record))
                        ->requiresConfirmation()
                        ->action(function (Order $record): void {
                            $record->update(['status' => OrderStatus::Shipped]);
                            ShopCheckout::addTrace($record, 'shipped', '待自提 '.$record->pickup_code);

                            Notification::make()
                                ->title(__('admin.notifications.order_ready_pickup'))
                                ->success()
                                ->send();
                        }),
                    Action::make('verify_pickup')
                        ->label(__('admin.actions.verify_pickup'))
                        ->icon(Heroicon::OutlinedCheckBadge)
                        ->color('success')
                        ->visible(fn (Order $record): bool => $record->isPickup() && in_array($record->status, [OrderStatus::Processing, OrderStatus::Shipped], true) && ! ShopGroupJoin::blocksShipping($record))
                        ->schema([
                            TextInput::make('pickup_code')
                                ->label(__('admin.fields.pickup_code'))
                                ->required()
                                ->maxLength(12),
                        ])
                        ->action(function (Order $record, array $data): void {
                            if ((string) $data['pickup_code'] !== (string) $record->pickup_code) {
                                Notification::make()
                                    ->title(__('admin.notifications.pickup_code_mismatch'))
                                    ->danger()
                                    ->send();

                                return;
                            }
                            $record->update(['status' => OrderStatus::Delivered]);
                            ShopCheckout::addTrace($record, 'delivered', '已自提核销');
                            ShopCheckout::rewardOnDelivered($record);

                            Notification::make()
                                ->title(__('admin.notifications.order_delivered'))
                                ->success()
                                ->send();
                        }),
                    Action::make('ship')
                        ->label(__('admin.actions.ship'))
                        ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_SHOP_ORDERS_ACTIONS_SHIP) ?? Heroicon::Truck)
                        ->color('success')
                        ->visible(fn (Order $record): bool => $record->status === OrderStatus::Processing && ! $record->isPickup() && ! ShopGroupJoin::blocksShipping($record))
                        ->slideOver()
                        ->modalSubmitActionLabel(__('admin.actions.ship'))
                        ->schema([
                            TextInput::make('express_company')
                                ->label(__('admin.fields.express_company'))
                                ->required()
                                ->maxLength(80),
                            TextInput::make('express_no')
                                ->label(__('admin.fields.express_no'))
                                ->required()
                                ->maxLength(80),
                            Textarea::make('notes')
                                ->label(__('admin.fields.notes'))
                                ->rows(3),
                        ])
                        ->extraModalFooterActions([
                            Action::make('ship_and_notify')
                                ->label(__('admin.actions.ship_and_notify'))
                                ->color('info')
                                ->action(function (Order $record, array $data): void {
                                    $record->update([
                                        'status' => OrderStatus::Shipped,
                                        'notes' => $data['notes'] ?? null,
                                        'express_company' => $data['express_company'] ?? $record->express_company,
                                        'express_no' => $data['express_no'] ?? $record->express_no,
                                    ]);
                                    ShopCheckout::addTrace($record, 'shipped', '已发货 '.($data['express_company'] ?? '').' '.($data['express_no'] ?? ''));

                                    Notification::make()
                                        ->title(__('admin.notifications.order_shipped_notified'))
                                        ->success()
                                        ->send();
                                }),
                        ])
                        ->action(function (Order $record, array $data): void {
                            $record->update([
                                'status' => OrderStatus::Shipped,
                                'notes' => $data['notes'] ?? null,
                                'express_company' => $data['express_company'] ?? null,
                                'express_no' => $data['express_no'] ?? null,
                            ]);
                            ShopCheckout::addTrace($record, 'shipped', '已发货 '.($data['express_company'] ?? '').' '.($data['express_no'] ?? ''));

                            Notification::make()
                                ->title(__('admin.notifications.order_shipped'))
                                ->success()
                                ->send();
                        }),
                    Action::make('deliver')
                        ->label(__('admin.actions.deliver'))
                        ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_SHOP_ORDERS_ACTIONS_DELIVER) ?? Heroicon::CheckBadge)
                        ->color('success')
                        ->visible(fn (Order $record): bool => $record->status === OrderStatus::Shipped)
                        ->requiresConfirmation()
                        ->action(function (Order $record): void {
                            $record->update(['status' => OrderStatus::Delivered]);
                            ShopCheckout::addTrace($record, 'delivered', '已送达');
                            ShopCheckout::rewardOnDelivered($record);

                            Notification::make()
                                ->title(__('admin.notifications.order_delivered'))
                                ->success()
                                ->send();
                        }),
                    EditAction::make(),
                    Action::make('cancel')
                        ->label(__('admin.actions.cancel'))
                        ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_SHOP_ORDERS_ACTIONS_CANCEL) ?? Heroicon::XCircle)
                        ->color('danger')
                        ->visible(fn (Order $record): bool => ! in_array($record->status, [OrderStatus::Delivered, OrderStatus::Cancelled])
                            || ($record->status === OrderStatus::Delivered && $record->fulfilled_at !== null))
                        ->disabled(fn (Order $record): bool => $record->status === OrderStatus::Shipped)
                        ->requiresConfirmation()
                        ->action(function (Order $record): void {
                            ShopCheckout::cancel($record);

                            Notification::make()
                                ->title(__('admin.notifications.order_cancelled'))
                                ->danger()
                                ->send();
                        }),
                    DeleteAction::make()
                        ->action(function (): void {
                            Notification::make()
                                ->title(__('admin.notifications.demo_keep'))
                                ->warning()
                                ->send();
                        }),
                ]),
            ])
            ->groupedBulkActions([
                DeleteBulkAction::make()
                    ->action(function (): void {
                        Notification::make()
                            ->title(__('admin.notifications.demo_keep'))
                            ->warning()
                            ->send();
                    }),
            ])
            ->groups([
                Group::make('created_at')
                    ->label(__('admin.fields.ordered_at'))
                    ->date()
                    ->collapsible(),
            ]);
    }
}
