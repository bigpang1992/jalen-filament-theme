<?php

namespace App\Filament\Resources\HR\Expenses\Schemas;

use App\Enums\ExpenseCategory;
use App\Enums\ExpenseStatus;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class ExpenseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('admin.sections.details'))
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('expense_number')
                            ->label(__('admin.fields.expense_number'))
                            ->default(fn () => 'EXP-' . str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT))
                            ->disabled()
                            ->dehydrated()
                            ->required()
                            ->maxLength(255),

                        Select::make('employee_id')
                            ->label(__('admin.fields.employee'))
                            ->relationship('employee', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),

                        Select::make('project_id')
                            ->label(__('admin.fields.project'))
                            ->relationship('project', 'name')
                            ->searchable()
                            ->preload(),

                        ToggleButtons::make('category')
                            ->label(__('admin.fields.category'))
                            ->options(ExpenseCategory::class)
                            ->inline()
                            ->required()
                            ->columnSpanFull(),

                        ToggleButtons::make('status')
                            ->label(__('admin.fields.status'))
                            ->options(ExpenseStatus::class)
                            ->inline()
                            ->required()
                            ->default(ExpenseStatus::Draft)
                            ->columnSpanFull(),

                        Textarea::make('description')
                            ->label(__('admin.fields.description'))
                            ->required()
                            ->maxLength(65535)
                            ->columnSpanFull(),
                    ]),

                Section::make(__('admin.sections.line_items'))
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('expenseLines')
                            ->hiddenLabel()
                            ->relationship()
                            ->defaultItems(1)
                            ->afterStateUpdated(function (?array $state, Set $set): void {
                                $total = collect($state ?? [])
                                    ->sum(fn (array $line): float => (int) ($line['quantity'] ?? 1) * (float) ($line['unit_price'] ?? 0));

                                $set('total_amount', number_format($total, 2, '.', ''));
                            })
                            ->table([
                                TableColumn::make(__('admin.fields.description')),
                                TableColumn::make(__('admin.fields.quantity'))
                                    ->width(100),
                                TableColumn::make(__('admin.fields.unit_price'))
                                    ->width(120),
                                TableColumn::make(__('admin.fields.amount'))
                                    ->width(120),
                                TableColumn::make(__('admin.fields.date'))
                                    ->width(150),
                            ])
                            ->schema([
                                TextInput::make('description')
                                    ->label(__('admin.fields.description'))
                                    ->required()
                                    ->maxLength(255),

                                TextInput::make('quantity')
                                    ->label(__('admin.fields.quantity'))
                                    ->integer()
                                    ->minValue(1)
                                    ->maxValue(2147483647)
                                    ->default(1)
                                    ->required()
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Get $get, Set $set): void {
                                        $quantity = (int) ($get('quantity') ?? 1);
                                        $unitPrice = (float) ($get('unit_price') ?? 0);
                                        $set('amount', number_format($quantity * $unitPrice, 2, '.', ''));
                                    }),

                                TextInput::make('unit_price')
                                    ->label(__('admin.fields.unit_price'))
                                    ->numeric()
                                    ->prefix('$')
                                    ->minValue(0)
                                    ->maxValue(99999999.99)
                                    ->required()
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Get $get, Set $set): void {
                                        $quantity = (int) ($get('quantity') ?? 1);
                                        $unitPrice = (float) ($get('unit_price') ?? 0);
                                        $set('amount', number_format($quantity * $unitPrice, 2, '.', ''));
                                    }),

                                TextInput::make('amount')
                                    ->label(__('admin.fields.amount'))
                                    ->numeric()
                                    ->prefix('$')
                                    ->minValue(0)
                                    ->maxValue(99999999.99)
                                    ->disabled()
                                    ->dehydrated(),

                                DatePicker::make('date')
                                    ->label(__('admin.fields.date'))
                                    ->required()
                                    ->default(now()),
                            ])
                            ->columnSpanFull(),
                    ]),

                Section::make(__('admin.sections.summary'))
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('total_amount')
                            ->label(__('admin.fields.total_amount'))
                            ->numeric()
                            ->prefix('$')
                            ->minValue(0)
                            ->maxValue(99999999.99)
                            ->disabled()
                            ->dehydrated(),

                        Select::make('currency')
                            ->label(__('admin.fields.currency'))
                            ->required()
                            ->options([
                                'USD' => 'USD',
                            ])
                            ->default('USD')
                            ->disabled()
                            ->dehydrated()
                            ->rules(['in:USD']),

                        FileUpload::make('receipt_path')
                            ->label(__('admin.fields.receipt'))
                            ->directory('expense-receipts'),

                        Textarea::make('notes')
                            ->label(__('admin.fields.notes'))
                            ->maxLength(65535)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
