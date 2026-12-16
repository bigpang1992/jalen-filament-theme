<?php

namespace App\Filament\Resources\HR\Tasks\Tables;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Filament\DemoIconAlias;
use App\Models\HR\Task;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ReplicateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\Width;
use Filament\Support\Facades\FilamentIcon;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

class TasksTable
{
    public static function configure(Table $table, bool $projectScoped = false): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label(__('admin.fields.title'))
                    ->searchable()
                    ->sortable()
                    ->weight(FontWeight::Medium)
                    ->limit(40)
                    ->tooltip(fn (?string $state): ?string => filled($state) && mb_strlen($state) > 40 ? $state : null),

                ...($projectScoped ? [] : [
                    TextColumn::make('project.name')
                        ->label(__('admin.fields.project'))
                        ->searchable()
                        ->sortable(),
                ]),

                TextColumn::make('assignee.name')
                    ->label(__('admin.fields.assignee'))
                    ->searchable()
                    ->sortable()
                    ->toggleable()
                    ->placeholder(__('admin.placeholders.unassigned')),

                TextColumn::make('status')
                    ->label(__('admin.fields.status'))
                    ->badge(),

                TextColumn::make('priority')
                    ->label(__('admin.fields.priority'))
                    ->badge(),

                TextColumn::make('estimated_hours')
                    ->label(__('admin.fields.estimated_hours'))
                    ->numeric(1)
                    ->alignEnd()
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('due_date')
                    ->label(__('admin.fields.due_date'))
                    ->date()
                    ->sortable()
                    ->toggleable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->groups([
                ...($projectScoped ? [] : [
                    Group::make('project.name')
                        ->label(__('admin.fields.project')),
                ]),
                Group::make('status')
                    ->label(__('admin.fields.status')),
                Group::make('priority')
                    ->label(__('admin.fields.priority')),
                Group::make('assignee.name')
                    ->label(__('admin.fields.assignee')),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('admin.fields.status'))
                    ->options(TaskStatus::class),

                SelectFilter::make('priority')
                    ->label(__('admin.fields.priority'))
                    ->options(TaskPriority::class),

                ...($projectScoped ? [] : [
                    SelectFilter::make('project')
                        ->label(__('admin.fields.project'))
                        ->relationship('project', 'name'),
                ]),

                SelectFilter::make('assignee')
                    ->label(__('admin.fields.assignee'))
                    ->relationship('assignee', 'name'),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('start')
                        ->label(__('admin.actions.start'))
                        ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_TASKS_ACTIONS_START) ?? Heroicon::Play)
                        ->color('success')
                        ->visible(fn (Task $record): bool => in_array($record->status, [TaskStatus::Backlog, TaskStatus::Todo]))
                        ->action(function (Task $record): void {
                            $record->update(['status' => TaskStatus::InProgress]);

                            Notification::make()
                                ->title(__('admin.notifications.task_started'))
                                ->success()
                                ->send();
                        }),
                    Action::make('send_to_review')
                        ->label(__('admin.actions.send_to_review'))
                        ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_TASKS_ACTIONS_SEND_TO_REVIEW) ?? Heroicon::Eye)
                        ->color('info')
                        ->visible(fn (Task $record): bool => $record->status === TaskStatus::InProgress)
                        ->action(function (Task $record): void {
                            $record->update(['status' => TaskStatus::InReview]);

                            Notification::make()
                                ->title(__('admin.notifications.task_sent_to_review'))
                                ->success()
                                ->send();
                        }),
                    Action::make('complete')
                        ->label(__('admin.actions.complete'))
                        ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_TASKS_ACTIONS_COMPLETE) ?? Heroicon::CheckCircle)
                        ->color('success')
                        ->modalWidth(Width::Medium)
                        ->modalSubmitActionLabel(__('admin.actions.complete'))
                        ->visible(fn (Task $record): bool => in_array($record->status, [TaskStatus::InProgress, TaskStatus::InReview]))
                        ->fillForm(fn (Task $record): array => [
                            'actual_hours' => $record->actual_hours,
                        ])
                        ->schema([
                            TextInput::make('actual_hours')
                                ->label(__('admin.fields.actual_hours'))
                                ->numeric()
                                ->step(0.5)
                                ->minValue(0)
                                ->maxValue(99999.9)
                                ->suffix(__('admin.suffixes.hours')),
                        ])
                        ->action(function (Task $record, array $data): void {
                            $record->update([
                                'status' => TaskStatus::Completed,
                                'completed_at' => now(),
                                'actual_hours' => $data['actual_hours'],
                            ]);

                            Notification::make()
                                ->title(__('admin.notifications.task_completed'))
                                ->success()
                                ->send();
                        }),
                    Action::make('assign')
                        ->label(__('admin.actions.assign'))
                        ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_TASKS_ACTIONS_ASSIGN) ?? Heroicon::UserPlus)
                        ->modalWidth(Width::Medium)
                        ->modalSubmitActionLabel(__('admin.actions.assign'))
                        ->schema([
                            Select::make('assigned_to')
                                ->label(__('admin.fields.assigned_to'))
                                ->relationship('assignee', 'name')
                                ->searchable()
                                ->preload()
                                ->required(),
                        ])
                        ->action(fn (Task $record, array $data) => $record->update($data)),
                    Action::make('set_priority')
                        ->label(__('admin.actions.set_priority'))
                        ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_TASKS_ACTIONS_SET_PRIORITY) ?? Heroicon::Flag)
                        ->modalWidth(Width::Medium)
                        ->modalSubmitActionLabel(__('admin.actions.save'))
                        ->schema([
                            ToggleButtons::make('priority')
                                ->label(__('admin.fields.priority'))
                                ->options(TaskPriority::class)
                                ->inline()
                                ->required(),
                        ])
                        ->action(fn (Task $record, array $data) => $record->update($data)),
                    ReplicateAction::make()
                        ->requiresConfirmation()
                        ->excludeAttributes(['id', 'completed_at', 'actual_hours', 'sort']),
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
                BulkAction::make('set_status')
                    ->label(__('admin.actions.set_status'))
                    ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_TASKS_BULK_ACTIONS_SET_STATUS) ?? Heroicon::ArrowPathRoundedSquare)
                    ->color('gray')
                    ->schema([
                        ToggleButtons::make('status')
                            ->label(__('admin.fields.status'))
                            ->options(TaskStatus::class)
                            ->inline()
                            ->required(),
                    ])
                    ->action(function (Collection $records, array $data): void {
                        $records->each(fn (Task $record) => $record->update($data));

                        $status = $data['status'] instanceof TaskStatus
                            ? $data['status']->getLabel()
                            : (string) $data['status'];

                        Notification::make()
                            ->title(__('admin.notifications.tasks_updated', [
                                'count' => $records->count(),
                                'status' => $status,
                            ]))
                            ->success()
                            ->send();
                    })
                    ->deselectRecordsAfterCompletion(),
                BulkAction::make('assign')
                    ->label(__('admin.actions.assign'))
                    ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_TASKS_BULK_ACTIONS_ASSIGN) ?? Heroicon::UserPlus)
                    ->color('info')
                    ->schema([
                        Select::make('assigned_to')
                            ->label(__('admin.fields.assigned_to'))
                            ->relationship('assignee', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                    ])
                    ->action(function (Collection $records, array $data): void {
                        $records->each(fn (Task $record) => $record->update($data));
                    })
                    ->deselectRecordsAfterCompletion(),
                DeleteBulkAction::make()
                    ->action(function (): void {
                        Notification::make()
                            ->title(__('admin.notifications.demo_keep'))
                            ->warning()
                            ->send();
                    }),
            ])
            ->recordClasses(fn (Task $record) => match (true) {
                $record->status === TaskStatus::Completed => null,
                $record->due_date !== null && $record->due_date->isPast() => 'bg-danger-50 dark:bg-danger-950/50',
                default => null,
            });
    }
}
