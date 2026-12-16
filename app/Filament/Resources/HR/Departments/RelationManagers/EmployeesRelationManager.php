<?php

namespace App\Filament\Resources\HR\Departments\RelationManagers;

use App\Filament\Concerns\HasTranslatedRelationTitle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EmployeesRelationManager extends RelationManager
{
    use HasTranslatedRelationTitle;

    protected static string $relationship = 'employees';

    protected static string $titleTranslationKey = 'nav.employees';

    protected static ?string $recordTitleAttribute = 'name';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('admin.fields.name'))
                    ->searchable()
                    ->sortable()
                    ->weight(FontWeight::Medium),

                TextColumn::make('email')
                    ->label(__('admin.fields.email'))
                    ->searchable()
                    ->copyable(),

                TextColumn::make('job_title')
                    ->label(__('admin.fields.job_title'))
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('employment_type')
                    ->label(__('admin.fields.employment_type'))
                    ->badge(),

                IconColumn::make('is_active')
                    ->label(__('admin.fields.is_active'))
                    ->boolean(),
            ])
            ->defaultSort('name');
    }
}
