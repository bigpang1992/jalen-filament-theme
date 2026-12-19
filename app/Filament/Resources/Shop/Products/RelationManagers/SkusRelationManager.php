<?php

namespace App\Filament\Resources\Shop\Products\RelationManagers;

use App\Filament\Concerns\HasTranslatedRelationTitle;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SkusRelationManager extends RelationManager
{
    use HasTranslatedRelationTitle;

    protected static string $relationship = 'skus';

    protected static string $titleTranslationKey = 'nav.shop_skus';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('sku')->label(__('admin.fields.sku'))->required()->maxLength(80),
            TextInput::make('specs_label')->label(__('admin.fields.specs'))->required()->maxLength(160),
            TextInput::make('price')->label(__('admin.fields.price'))->numeric()->required(),
            TextInput::make('old_price')->label(__('admin.fields.old_price'))->numeric(),
            TextInput::make('qty')->label(__('admin.fields.qty'))->numeric()->required(),
            Toggle::make('is_visible')->label(__('admin.fields.is_visible'))->default(true),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sku')->label(__('admin.fields.sku')),
                TextColumn::make('specs_label')->label(__('admin.fields.specs')),
                TextColumn::make('price')->label(__('admin.fields.price')),
                TextColumn::make('qty')->label(__('admin.fields.qty')),
                IconColumn::make('is_visible')->boolean()->label(__('admin.fields.is_visible')),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
