<?php

namespace App\Filament\Resources\HR\Projects\Tables;

use App\Enums\ProjectStatus;
use App\Enums\TaskPriority;
use App\Filament\DemoIconAlias;
use App\Models\HR\Project;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\Width;
use Filament\Support\Facades\FilamentIcon;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class ProjectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('admin.fields.name'))
                    ->searchable()
                    ->sortable()
                    ->weight(FontWeight::Medium),

                TextColumn::make('status')
                    ->label(__('admin.fields.status'))
                    ->badge(),

                TextColumn::make('priority')
                    ->label(__('admin.fields.priority'))
                    ->badge(),

                TextColumn::make('department.name')
                    ->label(__('admin.fields.department'))
                    ->sortable()
                    ->toggleable()
                    ->placeholder(__('admin.placeholders.no_department')),

                TextColumn::make('budget')
                    ->label(__('admin.fields.budget'))
                    ->money('usd')
                    ->alignEnd()
                    ->sortable()
                    ->summarize(Sum::make()->money('usd')),

                TextColumn::make('spent')
                    ->label(__('admin.fields.spent'))
                    ->money('usd')
                    ->alignEnd()
                    ->sortable()
                    ->summarize(Sum::make()->money('usd')),

                TextColumn::make('progress')
                    ->label(__('admin.fields.progress'))
                    ->alignEnd()
                    ->state(fn (Project $record): string => $record->estimated_hours > 0
                        ? number_format(($record->actual_hours / $record->estimated_hours) * 100, 0) . '%'
                        : '0%'),

                TextColumn::make('start_date')
                    ->label(__('admin.fields.start_date'))
                    ->date()
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('end_date')
                    ->label(__('admin.fields.end_date'))
                    ->date()
                    ->sortable()
                    ->toggleable(),
            ])
            ->defaultSort('start_date', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label(__('admin.fields.status'))
                    ->options(ProjectStatus::class),

                SelectFilter::make('priority')
                    ->label(__('admin.fields.priority'))
                    ->options(TaskPriority::class),

                SelectFilter::make('department')
                    ->label(__('admin.fields.department'))
                    ->relationship('department', 'name'),

                TrashedFilter::make(),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    Action::make('change_status')
                        ->label(__('admin.actions.change_status'))
                        ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_PROJECTS_ACTIONS_CHANGE_STATUS) ?? Heroicon::ArrowPathRoundedSquare)
                        ->color('gray')
                        ->modalWidth(Width::Medium)
                        ->modalSubmitActionLabel(__('admin.actions.save'))
                        ->stickyModalFooter()
                        ->fillForm(fn (Project $record): array => [
                            'status' => $record->status,
                        ])
                        ->schema([
                            ToggleButtons::make('status')
                                ->label(__('admin.fields.status'))
                                ->options(ProjectStatus::class)
                                ->inline()
                                ->required(),
                        ])
                        ->action(fn (Project $record, array $data) => $record->update($data)),
                    Action::make('put_on_hold')
                        ->label(__('admin.actions.put_on_hold'))
                        ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_PROJECTS_ACTIONS_HOLD) ?? Heroicon::Pause)
                        ->color('warning')
                        ->visible(fn (Project $record): bool => $record->status === ProjectStatus::Active)
                        ->requiresConfirmation()
                        ->modalHeading(__('admin.actions.put_on_hold'))
                        ->modalDescription(__('admin.notifications.project_hold_confirm'))
                        ->modalIcon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_PROJECTS_MODALS_HOLD_WARNING) ?? Heroicon::ExclamationTriangle)
                        ->modalIconColor('warning')
                        ->action(function (Project $record): void {
                            $record->update(['status' => ProjectStatus::OnHold]);

                            Notification::make()
                                ->title(__('admin.notifications.project_on_hold'))
                                ->warning()
                                ->send();
                        }),
                    Action::make('resume')
                        ->label(__('admin.actions.resume'))
                        ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_PROJECTS_ACTIONS_RESUME) ?? Heroicon::Play)
                        ->color('success')
                        ->visible(fn (Project $record): bool => $record->status === ProjectStatus::OnHold)
                        ->action(function (Project $record): void {
                            $record->update(['status' => ProjectStatus::Active]);

                            Notification::make()
                                ->title(__('admin.notifications.project_resumed'))
                                ->success()
                                ->send();
                        }),
                    Action::make('complete')
                        ->label(__('admin.actions.complete'))
                        ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_PROJECTS_ACTIONS_COMPLETE) ?? Heroicon::CheckCircle)
                        ->color('success')
                        ->visible(fn (Project $record): bool => in_array($record->status, [ProjectStatus::Active, ProjectStatus::OnHold]))
                        ->requiresConfirmation()
                        ->action(function (Project $record): void {
                            $record->update([
                                'status' => ProjectStatus::Completed,
                                'end_date' => now(),
                            ]);

                            Notification::make()
                                ->title(__('admin.notifications.project_completed'))
                                ->success()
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
