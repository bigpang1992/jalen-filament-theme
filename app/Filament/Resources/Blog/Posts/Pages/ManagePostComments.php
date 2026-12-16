<?php

namespace App\Filament\Resources\Blog\Posts\Pages;

use App\Filament\DemoIconAlias;
use App\Filament\Resources\Blog\Posts\PostResource;
use BackedEnum;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRelatedRecords;
use Filament\Schemas\Schema;
use Filament\Support\Facades\FilamentIcon;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;

class ManagePostComments extends ManageRelatedRecords
{
    protected static string $resource = PostResource::class;

    protected static string $relationship = 'comments';

    public static function getNavigationIcon(): string | BackedEnum | Htmlable | null
    {
        return FilamentIcon::resolve(DemoIconAlias::RESOURCES_BLOG_POSTS_COMMENTS_NAVIGATION) ?? Heroicon::OutlinedChatBubbleLeftEllipsis;
    }

    public static function getNavigationLabel(): string
    {
        return (string) __('admin.nav.comments');
    }

    public static function getRelationshipTitle(): string
    {
        return (string) __('admin.nav.comments');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label(__('admin.fields.title'))
                    ->required(),

                Select::make('customer_id')
                    ->label(__('admin.fields.customer'))
                    ->relationship('customer', 'name')
                    ->searchable()
                    ->required(),

                Toggle::make('is_visible')
                    ->label(__('admin.fields.is_visible_public'))
                    ->default(true),

                RichEditor::make('content')
                    ->label(__('admin.fields.content'))
                    ->required(),
            ])
            ->columns(1);
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TextEntry::make('title')
                    ->label(__('admin.fields.title'))
                    ->placeholder(__('admin.placeholders.none')),
                TextEntry::make('customer.name')
                    ->label(__('admin.fields.customer'))
                    ->placeholder(__('admin.placeholders.none')),
                IconEntry::make('is_visible')
                    ->label(__('admin.fields.is_visible_public')),
                TextEntry::make('content')
                    ->label(__('admin.fields.content'))
                    ->markdown()
                    ->placeholder(__('admin.placeholders.none')),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('admin.nav.comments'))
            ->pluralModelLabel(__('admin.nav.comments'))
            ->recordTitleAttribute('title')
            ->columns([
                TextColumn::make('title')
                    ->label(__('admin.fields.title'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('customer.name')
                    ->label(__('admin.fields.customer'))
                    ->searchable()
                    ->sortable(),

                IconColumn::make('is_visible')
                    ->label(__('admin.fields.is_visible_public'))
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->defaultSort('created_at', 'desc')
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make()
                    ->action(function (): void {
                        Notification::make()
                            ->title(__('admin.notifications.demo_keep'))
                            ->warning()
                            ->send();
                    }),
            ])
            ->groupedBulkActions([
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
