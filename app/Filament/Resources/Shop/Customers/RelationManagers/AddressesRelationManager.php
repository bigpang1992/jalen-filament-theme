<?php

namespace App\Filament\Resources\Shop\Customers\RelationManagers;

use App\Enums\CountryCode;
use App\Filament\Concerns\HasTranslatedRelationTitle;
use Filament\Actions\AttachAction;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AddressesRelationManager extends RelationManager
{
    use HasTranslatedRelationTitle;

    protected static string $relationship = 'addresses';

    protected static string $titleTranslationKey = 'nav.addresses';

    protected static ?string $recordTitleAttribute = 'full_address';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('street')
                    ->label(__('admin.fields.street')),

                TextInput::make('zip')
                    ->label(__('admin.fields.zip')),

                TextInput::make('city')
                    ->label(__('admin.fields.city')),

                TextInput::make('state')
                    ->label(__('admin.fields.state')),

                Select::make('country')
                    ->label(__('admin.fields.country'))
                    ->options(CountryCode::class)
                    ->searchable(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('street')
                    ->label(__('admin.fields.street'))
                    ->weight(FontWeight::Medium),

                TextColumn::make('zip')
                    ->label(__('admin.fields.zip')),

                TextColumn::make('city')
                    ->label(__('admin.fields.city')),

                TextColumn::make('country')
                    ->label(__('admin.fields.country')),
            ])
            ->filters([
                //
            ])
            ->defaultSort('city')
            ->stackedOnMobile()
            ->headerActions([
                AttachAction::make(),
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DetachAction::make(),
                DeleteAction::make(),
            ])
            ->groupedBulkActions([
                DetachBulkAction::make(),
                DeleteBulkAction::make(),
            ]);
    }
}
