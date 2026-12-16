<?php

namespace App\Filament\Resources\Shop\Customers\Tables;

use App\Filament\DemoIconAlias;
use App\Models\Shop\Customer;
use Filament\Actions\Action;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\Width;
use Filament\Support\Facades\FilamentIcon;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('admin.fields.name'))
                    ->searchable(isIndividual: true)
                    ->sortable()
                    ->weight(FontWeight::Medium),
                TextColumn::make('email')
                    ->label(__('admin.fields.email'))
                    ->searchable(isIndividual: true, isGlobal: false)
                    ->sortable()
                    ->copyable(),
                TextColumn::make('country')
                    ->label(__('admin.fields.country'))
                    ->getStateUsing(fn ($record): ?string => $record->addresses->first()?->country?->getLabel())
                    ->toggleable(),
                TextColumn::make('phone')
                    ->label(__('admin.fields.phone'))
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
            ])
            ->defaultSort('name')
            ->stackedOnMobile()
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('send_email')
                    ->label(__('admin.actions.send_email'))
                    ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_SHOP_CUSTOMERS_ACTIONS_SEND_EMAIL) ?? Heroicon::Envelope)
                    ->color('info')
                    ->modalWidth(Width::Large)
                    ->modalSubmitActionLabel(__('admin.actions.send'))
                    ->fillForm(fn (Customer $record): array => [
                        'to' => $record->email,
                    ])
                    ->schema([
                        TextInput::make('to')
                            ->label(__('admin.fields.to'))
                            ->email()
                            ->disabled()
                            ->dehydrated(),
                        TextInput::make('subject')
                            ->label(__('admin.fields.subject'))
                            ->required(),
                        RichEditor::make('body')
                            ->label(__('admin.fields.body'))
                            ->required()
                            ->columnSpanFull(),
                    ])
                    ->action(function (Customer $record): void {
                        Notification::make()
                            ->title(__('admin.notifications.email_sent', ['name' => $record->name]))
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
            ])
            ->groupedBulkActions([
                DeleteBulkAction::make()
                    ->action(function (): void {
                        Notification::make()
                            ->title(__('admin.notifications.demo_keep'))
                            ->warning()
                            ->send();
                    }),
            ]);
    }
}
