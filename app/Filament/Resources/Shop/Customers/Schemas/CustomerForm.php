<?php

namespace App\Filament\Resources\Shop\Customers\Schemas;

use App\Models\Shop\Customer;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->schema([
                        TextInput::make('name')
                            ->label(__('admin.fields.name'))
                            ->maxLength(255)
                            ->required(),

                        TextInput::make('email')
                            ->label(__('admin.fields.email'))
                            ->required()
                            ->email()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),

                        TextInput::make('phone')
                            ->label(__('admin.fields.phone'))
                            ->maxLength(255),

                        TextInput::make('password')
                            ->label(__('admin.fields.password'))
                            ->password()
                            ->revealable()
                            ->maxLength(80)
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->helperText(__('admin.helpers.customer_password')),

                        DatePicker::make('birthday')
                            ->label(__('admin.fields.birthday'))
                            ->maxDate('today'),

                        TextInput::make('points')
                            ->label(__('admin.fields.points'))
                            ->numeric()
                            ->default(0),

                        TextInput::make('balance')
                            ->label(__('admin.fields.balance'))
                            ->numeric()
                            ->default(0),

                        TextInput::make('wallet_debt')
                            ->label(__('admin.fields.wallet_debt'))
                            ->numeric()
                            ->formatStateUsing(fn (?Customer $record): string => number_format($record?->walletDebt() ?? 0.0, 2, '.', ''))
                            ->disabled()
                            ->dehydrated(false)
                            ->visible(fn (?Customer $record): bool => $record !== null),

                        TextInput::make('invite_code')
                            ->label(__('admin.fields.invite_code'))
                            ->maxLength(16),

                        Select::make('customer_group_id')
                            ->label(__('admin.fields.customer_group'))
                            ->relationship('customerGroup', 'name')
                            ->searchable()
                            ->preload(),
                    ])
                    ->columns(2)
                    ->columnSpan(['lg' => fn (?Customer $record) => $record === null ? 3 : 2]),

                Section::make()
                    ->schema([
                        TextEntry::make('created_at')
                            ->label(__('admin.fields.created_at'))
                            ->state(fn (Customer $record): ?string => $record->created_at?->diffForHumans()),

                        TextEntry::make('updated_at')
                            ->label(__('admin.fields.updated_at'))
                            ->state(fn (Customer $record): ?string => $record->updated_at?->diffForHumans()),
                    ])
                    ->columnSpan(['lg' => 1])
                    ->hidden(fn (?Customer $record) => $record === null),
            ])
            ->columns(3);
    }
}
