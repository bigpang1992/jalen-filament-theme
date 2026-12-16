<?php

namespace App\Filament\Resources\HR\Expenses\Tables;

use App\Enums\ExpenseStatus;
use App\Filament\DemoIconAlias;
use App\Models\HR\Expense;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\Width;
use Filament\Support\Facades\FilamentIcon;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class ExpensesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('expense_number')
                    ->label(__('admin.fields.expense_number'))
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->weight(FontWeight::Medium),

                TextColumn::make('employee.name')
                    ->label(__('admin.fields.employee'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('category')
                    ->label(__('admin.fields.category'))
                    ->badge(),

                TextColumn::make('status')
                    ->label(__('admin.fields.status'))
                    ->badge(),

                TextColumn::make('total_amount')
                    ->label(__('admin.fields.total_amount'))
                    ->money('usd')
                    ->alignEnd()
                    ->sortable()
                    ->summarize(Sum::make()->money('usd')),

                TextColumn::make('project.name')
                    ->label(__('admin.fields.project'))
                    ->sortable()
                    ->toggleable()
                    ->placeholder(__('admin.placeholders.no_project')),

                TextColumn::make('submitted_at')
                    ->label(__('admin.fields.submitted_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    Action::make('approve')
                        ->label(__('admin.actions.approve'))
                        ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_EXPENSES_ACTIONS_APPROVE) ?? Heroicon::Check)
                        ->color('success')
                        ->visible(fn (Expense $record): bool => $record->status === ExpenseStatus::Submitted)
                        ->requiresConfirmation()
                        ->action(function (Expense $record): void {
                            $record->update([
                                'status' => ExpenseStatus::Approved,
                                'approved_at' => now(),
                            ]);

                            Notification::make()
                                ->title(__('admin.notifications.expense_approved'))
                                ->success()
                                ->send();
                        }),
                    Action::make('reject')
                        ->label(__('admin.actions.reject'))
                        ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_EXPENSES_ACTIONS_REJECT) ?? Heroicon::XMark)
                        ->color('danger')
                        ->visible(fn (Expense $record): bool => $record->status === ExpenseStatus::Submitted)
                        ->modalWidth(Width::Medium)
                        ->modalSubmitActionLabel(__('admin.actions.reject'))
                        ->schema([
                            Textarea::make('rejection_reason')
                                ->required()
                                ->label(__('admin.fields.rejection_reason')),
                        ])
                        ->action(function (Expense $record, array $data): void {
                            $record->update([
                                'status' => ExpenseStatus::Rejected,
                                'notes' => $data['rejection_reason'],
                            ]);

                            Notification::make()
                                ->title(__('admin.notifications.expense_rejected'))
                                ->danger()
                                ->send();
                        }),
                    Action::make('submit')
                        ->label(__('admin.actions.submit'))
                        ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_EXPENSES_ACTIONS_SUBMIT) ?? Heroicon::PaperAirplane)
                        ->color('info')
                        ->visible(fn (Expense $record): bool => $record->status === ExpenseStatus::Draft)
                        ->requiresConfirmation()
                        ->before(function (Expense $record): void {
                            if ($record->total_amount <= 0) {
                                Notification::make()
                                    ->title(__('admin.notifications.expense_empty'))
                                    ->danger()
                                    ->send();

                                throw ValidationException::withMessages([]);
                            }
                        })
                        ->action(function (Expense $record): void {
                            $record->update([
                                'status' => ExpenseStatus::Submitted,
                                'submitted_at' => now(),
                            ]);
                        })
                        ->after(function (Expense $record): void {
                            Notification::make()
                                ->title(__('admin.notifications.expense_submitted', [
                                    'number' => $record->expense_number,
                                ]))
                                ->success()
                                ->send();
                        }),
                    Action::make('reimburse')
                        ->label(__('admin.actions.reimburse'))
                        ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_EXPENSES_ACTIONS_REIMBURSE) ?? Heroicon::Banknotes)
                        ->color('success')
                        ->visible(fn (Expense $record): bool => $record->status === ExpenseStatus::Approved)
                        ->requiresConfirmation()
                        ->action(function (Expense $record): void {
                            $record->update(['status' => ExpenseStatus::Reimbursed]);

                            Notification::make()
                                ->title(__('admin.notifications.expense_reimbursed'))
                                ->success()
                                ->send();
                        }),
                    Action::make('flag')
                        ->label(__('admin.actions.flag'))
                        ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_EXPENSES_ACTIONS_FLAG) ?? Heroicon::Flag)
                        ->color('warning')
                        ->modalWidth(Width::Medium)
                        ->modalSubmitActionLabel(__('admin.actions.flag'))
                        ->schema([
                            Textarea::make('flag_reason')
                                ->required()
                                ->label(__('admin.fields.flag_reason')),
                        ])
                        ->action(function (Expense $record, array $data): void {
                            $record->update([
                                'status' => ExpenseStatus::Draft,
                                'notes' => $data['flag_reason'],
                            ]);

                            Notification::make()
                                ->title(__('admin.notifications.expense_flagged'))
                                ->warning()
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
            ]);
    }
}
