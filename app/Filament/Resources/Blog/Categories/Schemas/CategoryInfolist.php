<?php

namespace App\Filament\Resources\Blog\Categories\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class CategoryInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('name')
                    ->label(__('admin.fields.name')),
                TextEntry::make('slug')
                    ->label(__('admin.fields.slug'))
                    ->copyable(),
                TextEntry::make('description')
                    ->label(__('admin.fields.description'))
                    ->placeholder(__('admin.placeholders.no_description')),
                IconEntry::make('is_visible')
                    ->label(__('admin.fields.is_visible')),
                TextEntry::make('updated_at')
                    ->label(__('admin.fields.updated_at'))
                    ->dateTime(),
            ])
            ->columns(1)
            ->inlineLabel();
    }
}
