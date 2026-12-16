<?php

namespace App\Filament\Resources\HR\LeaveRequests\Tables;

use App\Enums\LeaveStatus;
use App\Filament\DemoIconAlias;
use App\Models\HR\LeaveRequest;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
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
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

class LeaveRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee.name')
                    ->label(__('admin.fields.employee'))
                    ->searchable()
                    ->sortable()
                    ->weight(FontWeight::Medium),

                TextColumn::make('type')
                    ->label(__('admin.fields.type'))
                    ->badge(),

                SelectColumn::make('status')
                    ->label(__('admin.fields.status'))
                    ->options(LeaveStatus::class)
                    ->selectablePlaceholder(false)
                    ->rules(['required']),

                TextColumn::make('start_date')
                    ->label(__('admin.fields.start_date'))
                    ->date()
                    ->sortable(),

                TextColumn::make('end_date')
                    ->label(__('admin.fields.end_date'))
                    ->date()
                    ->sortable(),

                TextColumn::make('days_requested')
                    ->label(__('admin.fields.days_requested'))
                    ->numeric(1)
                    ->alignEnd()
                    ->sortable()
                    ->summarize(Sum::make()),

                TextColumn::make('approver.name')
                    ->label(__('admin.fields.approver'))
                    ->toggleable()
                    ->toggledHiddenByDefault()
                    ->placeholder(__('admin.placeholders.unassigned')),
            ])
            ->defaultSort('start_date', 'desc')
            ->recordActions([
                ActionGroup::make([
                    Action::make('approve')
                        ->label(__('admin.actions.approve'))
                        ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_LEAVE_REQUESTS_ACTIONS_APPROVE) ?? Heroicon::Check)
                        ->color('success')
                        ->visible(fn (LeaveRequest $record): bool => $record->status === LeaveStatus::Pending)
                        ->requiresConfirmation()
                        ->action(function (LeaveRequest $record): void {
                            $record->update([
                                'status' => LeaveStatus::Approved,
                                'reviewed_at' => now(),
                            ]);

                            Notification::make()
                                ->title(__('admin.notifications.leave_approved'))
                                ->success()
                                ->send();
                        }),
                    Action::make('reject')
                        ->label(__('admin.actions.reject'))
                        ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_LEAVE_REQUESTS_ACTIONS_REJECT) ?? Heroicon::XMark)
                        ->color('danger')
                        ->visible(fn (LeaveRequest $record): bool => $record->status === LeaveStatus::Pending)
                        ->modalWidth(Width::Medium)
                        ->modalSubmitActionLabel(__('admin.actions.reject'))
                        ->schema([
                            Textarea::make('reviewer_notes')
                                ->label(__('admin.fields.rejection_reason'))
                                ->required(),
                        ])
                        ->action(function (LeaveRequest $record, array $data): void {
                            $record->update([
                                'status' => LeaveStatus::Rejected,
                                'reviewer_notes' => $data['reviewer_notes'],
                                'reviewed_at' => now(),
                            ]);

                            Notification::make()
                                ->title(__('admin.notifications.leave_rejected'))
                                ->danger()
                                ->send();
                        }),
                    ViewAction::make(),
                    EditAction::make(),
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
                BulkAction::make('approve')
                    ->label(__('admin.actions.approve'))
                    ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_LEAVE_REQUESTS_BULK_ACTIONS_APPROVE) ?? Heroicon::Check)
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(function (Collection $records): void {
                        $records->each(function (LeaveRequest $record): void {
                            if ($record->status === LeaveStatus::Pending) {
                                $record->update([
                                    'status' => LeaveStatus::Approved,
                                    'reviewed_at' => now(),
                                ]);
                            }
                        });
                    })
                    ->deselectRecordsAfterCompletion(),
                BulkAction::make('reject')
                    ->label(__('admin.actions.reject'))
                    ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_LEAVE_REQUESTS_BULK_ACTIONS_REJECT) ?? Heroicon::XMark)
                    ->color('danger')
                    ->schema([
                        Textarea::make('reviewer_notes')
                            ->label(__('admin.fields.rejection_reason'))
                            ->required(),
                    ])
                    ->action(function (Collection $records, array $data): void {
                        $records->each(function (LeaveRequest $record) use ($data): void {
                            if ($record->status === LeaveStatus::Pending) {
                                $record->update([
                                    'status' => LeaveStatus::Rejected,
                                    'reviewer_notes' => $data['reviewer_notes'],
                                    'reviewed_at' => now(),
                                ]);
                            }
                        });
                    })
                    ->deselectRecordsAfterCompletion(),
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
