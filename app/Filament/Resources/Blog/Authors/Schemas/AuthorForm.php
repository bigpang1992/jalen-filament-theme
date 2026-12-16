<?php

namespace App\Filament\Resources\Blog\Authors\Schemas;

use App\Models\Blog\Author;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class AuthorForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('admin.fields.name'))
                    ->required()
                    ->maxLength(255),

                TextInput::make('email')
                    ->label(__('admin.fields.email'))
                    ->required()
                    ->maxLength(255)
                    ->email()
                    ->unique(Author::class, 'email', ignoreRecord: true),

                RichEditor::make('bio')
                    ->label(__('admin.fields.bio'))
                    ->columnSpan('full'),

                TextInput::make('github_handle')
                    ->label(__('admin.fields.github_handle'))
                    ->maxLength(255),

                TextInput::make('twitter_handle')
                    ->label(__('admin.fields.twitter_handle'))
                    ->maxLength(255),
            ]);
    }
}
