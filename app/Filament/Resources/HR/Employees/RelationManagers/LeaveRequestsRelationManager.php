<?php

namespace App\Filament\Resources\HR\Employees\RelationManagers;

use App\Filament\Concerns\HasTranslatedRelationTitle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LeaveRequestsRelationManager extends RelationManager
{
    use HasTranslatedRelationTitle;

    protected static string $relationship = 'leaveRequests';

    protected static string $titleTranslationKey = 'nav.leave_requests';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('type')
                    ->label(__('admin.fields.type'))
                    ->badge()
                    ->weight(FontWeight::Medium),

                TextColumn::make('status')
                    ->label(__('admin.fields.status'))
                    ->badge(),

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
                    ->sortable(),
            ])
            ->defaultSort('start_date', 'desc');
    }
}
