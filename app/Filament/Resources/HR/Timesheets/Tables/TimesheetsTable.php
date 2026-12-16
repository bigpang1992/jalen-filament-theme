<?php

namespace App\Filament\Resources\HR\Timesheets\Tables;

use App\Filament\DemoIconAlias;
use App\Models\HR\Timesheet;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Facades\FilamentIcon;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Summarizers\Average;
use Filament\Tables\Columns\Summarizers\Count;
use Filament\Tables\Columns\Summarizers\Range;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class TimesheetsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee.name')
                    ->label(__('admin.fields.employee'))
                    ->searchable()
                    ->sortable()
                    ->weight(FontWeight::Medium)
                    ->summarize(Count::make()),

                TextColumn::make('project.name')
                    ->label(__('admin.fields.project'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('task.title')
                    ->label(__('admin.fields.task'))
                    ->searchable()
                    ->limit(30)
                    ->tooltip(fn (?string $state): ?string => filled($state) && mb_strlen($state) > 30 ? $state : null)
                    ->toggleable()
                    ->placeholder(__('admin.placeholders.no_task')),

                TextColumn::make('date')
                    ->label(__('admin.fields.date'))
                    ->date()
                    ->sortable()
                    ->summarize(Range::make()->minimalDateTimeDifference()),

                TextColumn::make('hours')
                    ->label(__('admin.fields.hours'))
                    ->numeric(1)
                    ->alignEnd()
                    ->sortable()
                    ->summarize([
                        Sum::make()->label(__('admin.summaries.sum')),
                        Average::make()->label(__('admin.summaries.average')),
                    ]),

                IconColumn::make('is_billable')
                    ->label(__('admin.fields.is_billable'))
                    ->boolean()
                    ->toggleable(),

                TextColumn::make('hourly_rate')
                    ->label(__('admin.fields.hourly_rate'))
                    ->money('usd')
                    ->alignEnd()
                    ->sortable()
                    ->toggleable()
                    ->copyable(),

                TextColumn::make('total_cost')
                    ->label(__('admin.fields.total_cost'))
                    ->money('usd')
                    ->alignEnd()
                    ->sortable()
                    ->summarize(Sum::make()->money('usd')),
            ])
            ->defaultSort('date', 'desc')
            ->groups([
                Group::make('employee.name')
                    ->label(__('admin.fields.employee'))
                    ->collapsible(),
                Group::make('project.name')
                    ->label(__('admin.fields.project'))
                    ->collapsible(),
                Group::make('date')
                    ->label(__('admin.fields.date'))
                    ->date()
                    ->collapsible(),
            ])
            ->filters([
                SelectFilter::make('employee')
                    ->label(__('admin.fields.employee'))
                    ->relationship('employee', 'name'),

                SelectFilter::make('project')
                    ->label(__('admin.fields.project'))
                    ->relationship('project', 'name'),

                TernaryFilter::make('is_billable')
                    ->label(__('admin.fields.is_billable')),

                Filter::make('date_range')
                    ->label(__('admin.filters.date_range'))
                    ->form([
                        DatePicker::make('from')
                            ->label(__('admin.fields.from')),
                        DatePicker::make('until')
                            ->label(__('admin.fields.until')),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'] ?? null,
                                fn (Builder $query, $date): Builder => $query->whereDate('date', '>=', $date),
                            )
                            ->when(
                                $data['until'] ?? null,
                                fn (Builder $query, $date): Builder => $query->whereDate('date', '<=', $date),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['from'] ?? null) {
                            $indicators['from'] = __('admin.filters.from', [
                                'date' => Carbon::parse($data['from'])->toFormattedDateString(),
                            ]);
                        }
                        if ($data['until'] ?? null) {
                            $indicators['until'] = __('admin.filters.until', [
                                'date' => Carbon::parse($data['until'])->toFormattedDateString(),
                            ]);
                        }

                        return $indicators;
                    }),
            ])
            ->recordActions([
                Action::make('toggle_billable')
                    ->label(fn (Timesheet $record): string => $record->is_billable
                        ? __('admin.actions.mark_non_billable')
                        : __('admin.actions.mark_billable'))
                    ->iconButton()
                    ->icon(fn (Timesheet $record): string | BackedEnum | Htmlable => $record->is_billable
                        ? (FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_TIMESHEETS_ACTIONS_MARK_NON_BILLABLE) ?? Heroicon::CurrencyDollar)
                        : (FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_TIMESHEETS_ACTIONS_MARK_BILLABLE) ?? Heroicon::NoSymbol))
                    ->color(fn (Timesheet $record): string => $record->is_billable ? 'success' : 'gray')
                    ->disabled(fn (Timesheet $record): bool => $record->date->isBefore(now()->subDays(7)))
                    ->action(fn (Timesheet $record) => $record->update(['is_billable' => ! $record->is_billable])),
                EditAction::make(),
            ])
            ->groupedBulkActions([
                BulkAction::make('mark_billable')
                    ->label(__('admin.actions.mark_billable'))
                    ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_TIMESHEETS_BULK_ACTIONS_MARK_BILLABLE) ?? Heroicon::CurrencyDollar)
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(function (Collection $records): void {
                        $records->each(fn (Timesheet $record) => $record->update(['is_billable' => true]));
                    })
                    ->deselectRecordsAfterCompletion(),
                BulkAction::make('mark_non_billable')
                    ->label(__('admin.actions.mark_non_billable'))
                    ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_TIMESHEETS_BULK_ACTIONS_MARK_NON_BILLABLE) ?? Heroicon::NoSymbol)
                    ->color('gray')
                    ->requiresConfirmation()
                    ->action(function (Collection $records): void {
                        $records->each(fn (Timesheet $record) => $record->update(['is_billable' => false]));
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
