<?php

namespace App\Filament\Resources\HR\Projects\RelationManagers;

use App\Filament\Concerns\HasTranslatedRelationTitle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TimesheetsRelationManager extends RelationManager
{
    use HasTranslatedRelationTitle;

    protected static string $relationship = 'timesheets';

    protected static string $titleTranslationKey = 'nav.timesheets';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee.name')
                    ->label(__('admin.fields.employee'))
                    ->sortable()
                    ->weight(FontWeight::Medium),

                TextColumn::make('date')
                    ->label(__('admin.fields.date'))
                    ->date()
                    ->sortable(),

                TextColumn::make('hours')
                    ->label(__('admin.fields.hours'))
                    ->numeric(1)
                    ->alignEnd()
                    ->sortable()
                    ->summarize(Sum::make()->label(__('admin.summaries.sum'))),

                IconColumn::make('is_billable')
                    ->label(__('admin.fields.is_billable'))
                    ->boolean(),

                TextColumn::make('total_cost')
                    ->label(__('admin.fields.total_cost'))
                    ->money('usd')
                    ->alignEnd()
                    ->sortable()
                    ->summarize(Sum::make()->money('usd')->label(__('admin.summaries.sum'))),
            ])
            ->defaultSort('date', 'desc');
    }
}
