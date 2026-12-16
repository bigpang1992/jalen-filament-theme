<?php

namespace App\Filament\Resources\HR\Expenses\Schemas;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ExpenseInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('admin.sections.expense_details'))
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('expense_number')
                            ->label(__('admin.fields.expense_number'))
                            ->copyable(),
                        TextEntry::make('employee.name')
                            ->label(__('admin.fields.employee')),
                        TextEntry::make('category')
                            ->label(__('admin.fields.category'))
                            ->badge(),
                        TextEntry::make('status')
                            ->label(__('admin.fields.status'))
                            ->badge(),
                        TextEntry::make('total_amount')
                            ->label(__('admin.fields.total_amount'))
                            ->money('usd'),
                        TextEntry::make('currency')
                            ->label(__('admin.fields.currency')),
                        TextEntry::make('project.name')
                            ->label(__('admin.fields.project'))
                            ->placeholder(__('admin.placeholders.no_project')),
                        TextEntry::make('submitted_at')
                            ->label(__('admin.fields.submitted_at'))
                            ->dateTime()
                            ->placeholder(__('admin.placeholders.not_submitted')),
                        TextEntry::make('approved_at')
                            ->label(__('admin.fields.approved_at'))
                            ->dateTime()
                            ->placeholder(__('admin.placeholders.not_approved')),
                        TextEntry::make('description')
                            ->label(__('admin.fields.description'))
                            ->columnSpanFull(),
                        TextEntry::make('notes')
                            ->label(__('admin.fields.notes'))
                            ->placeholder(__('admin.placeholders.no_notes'))
                            ->columnSpanFull(),
                    ]),

                Section::make(__('admin.sections.line_items'))
                    ->columnSpanFull()
                    ->schema([
                        RepeatableEntry::make('expenseLines')
                            ->hiddenLabel()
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
                                TextEntry::make('description')
                                    ->label(__('admin.fields.description')),
                                TextEntry::make('quantity')
                                    ->label(__('admin.fields.quantity'))
                                    ->numeric(),
                                TextEntry::make('unit_price')
                                    ->label(__('admin.fields.unit_price'))
                                    ->money('usd'),
                                TextEntry::make('amount')
                                    ->label(__('admin.fields.amount'))
                                    ->money('usd'),
                                TextEntry::make('date')
                                    ->label(__('admin.fields.date'))
                                    ->date(),
                            ]),
                    ]),
            ]);
    }
}
