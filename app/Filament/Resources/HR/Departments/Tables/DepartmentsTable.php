<?php

namespace App\Filament\Resources\HR\Departments\Tables;

use App\Filament\DemoIconAlias;
use App\Models\HR\Department;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ReplicateAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\Width;
use Filament\Support\Facades\FilamentIcon;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Str;

class DepartmentsTable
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

                TextColumn::make('parent.name')
                    ->label(__('admin.fields.parent_department'))
                    ->toggleable()
                    ->placeholder(__('admin.placeholders.top_level')),

                TextColumn::make('employees_count')
                    ->counts('employees')
                    ->label(__('admin.fields.employees_count'))
                    ->alignEnd(),

                TextColumn::make('budget')
                    ->label(__('admin.fields.budget'))
                    ->money('usd')
                    ->alignEnd()
                    ->sortable(),

                ColorColumn::make('color')
                    ->label(__('admin.fields.color'))
                    ->toggleable(),

                IconColumn::make('is_active')
                    ->label(__('admin.fields.is_active'))
                    ->boolean(),
            ])
            ->defaultSort('name')
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('adjust_budget')
                        ->label(__('admin.actions.adjust_budget'))
                        ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_DEPARTMENTS_ACTIONS_ADJUST_BUDGET) ?? Heroicon::Banknotes)
                        ->color('success')
                        ->modalWidth(Width::ExtraSmall)
                        ->modalSubmitActionLabel(__('admin.actions.save'))
                        ->fillForm(fn (Department $record): array => [
                            'budget' => $record->budget,
                        ])
                        ->schema([
                            TextInput::make('budget')
                                ->label(__('admin.fields.budget'))
                                ->numeric()
                                ->prefix('$')
                                ->minValue(0)
                                ->maxValue(9999999999.99)
                                ->required(),
                        ])
                        ->action(fn (Department $record, array $data) => $record->update($data)),
                    Action::make('toggle_active')
                        ->icon(fn (Department $record): string | BackedEnum | Htmlable => $record->is_active
                            ? (FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_DEPARTMENTS_ACTIONS_DEACTIVATE) ?? Heroicon::XMark)
                            : (FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_DEPARTMENTS_ACTIONS_ACTIVATE) ?? Heroicon::Check))
                        ->label(fn (Department $record): string => $record->is_active
                            ? __('admin.actions.deactivate')
                            : __('admin.actions.activate'))
                        ->color(fn (Department $record): string => $record->is_active ? 'danger' : 'success')
                        ->action(fn (Department $record) => $record->update(['is_active' => ! $record->is_active])),
                    ReplicateAction::make()
                        ->requiresConfirmation()
                        ->excludeAttributes(['id', 'employees_count'])
                        ->beforeReplicaSaved(function (Department $replica): void {
                            $replica->slug = Str::slug($replica->name) . '-' . Str::random(5);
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
            ->recordClasses(fn ($record) => match (true) {
                $record->employees_count > $record->headcount_limit && $record->headcount_limit > 0 => 'bg-danger-50 dark:bg-danger-950/50',
                default => null,
            });
    }
}
