<?php

namespace App\Filament\Resources\HR\Projects\Pages;

use App\Enums\ProjectStatus;
use App\Filament\DemoIconAlias;
use App\Filament\Resources\HR\Projects\ProjectResource;
use App\Models\HR\Project;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Enums\Width;
use Filament\Support\Facades\FilamentIcon;
use Filament\Support\Icons\Heroicon;

class ViewProject extends ViewRecord
{
    protected static string $resource = ProjectResource::class;

    protected function getActions(): array
    {
        return [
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
                ->action(function (Project $record, array $data): void {
                    $record->update($data);
                    $this->refreshFormData(['status']);
                }),
            Action::make('put_on_hold')
                ->label(__('admin.actions.put_on_hold'))
                ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_PROJECTS_ACTIONS_HOLD) ?? Heroicon::Pause)
                ->color('warning')
                ->visible(fn (Project $record): bool => $record->status === ProjectStatus::Active)
                ->requiresConfirmation()
                ->modalHeading(__('admin.modals.hold_project'))
                ->modalDescription(__('admin.notifications.project_hold_confirm'))
                ->modalIcon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_PROJECTS_MODALS_HOLD_WARNING) ?? Heroicon::ExclamationTriangle)
                ->modalIconColor('warning')
                ->action(function (Project $record): void {
                    $record->update(['status' => ProjectStatus::OnHold]);
                    $this->refreshFormData(['status']);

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
                    $this->refreshFormData(['status']);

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
                    $this->refreshFormData(['status', 'end_date']);

                    Notification::make()
                        ->title(__('admin.notifications.project_completed'))
                        ->success()
                        ->send();
                }),
            EditAction::make(),
        ];
    }
}
