<?php

namespace App\Filament\Resources\Shop\Products\RelationManagers;

use App\Filament\Concerns\HasTranslatedRelationTitle;
use App\Filament\DemoIconAlias;
use App\Models\User;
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
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Facades\FilamentIcon;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CommentsRelationManager extends RelationManager
{
    use HasTranslatedRelationTitle;

    protected static string $relationship = 'comments';

    protected static string $titleTranslationKey = 'nav.comments';

    protected static ?string $recordTitleAttribute = 'title';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TextInput::make('title')
                    ->label(__('admin.fields.title'))
                    ->required(),

                Select::make('customer_id')
                    ->label(__('admin.fields.customer'))
                    ->relationship('customer', 'name')
                    ->searchable()
                    ->required(),

                TextInput::make('rating')
                    ->label(__('admin.fields.rating'))
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(5),

                Toggle::make('is_visible')
                    ->label(__('admin.fields.is_visible_public'))
                    ->default(true),

                RichEditor::make('content')
                    ->label(__('admin.fields.content'))
                    ->required(),
            ]);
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
            ->columns([
                TextColumn::make('title')
                    ->label(__('admin.fields.title'))
                    ->searchable()
                    ->sortable()
                    ->weight(FontWeight::Medium),

                TextColumn::make('customer.name')
                    ->label(__('admin.fields.customer'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('rating')
                    ->label(__('admin.fields.rating')),

                IconColumn::make('is_visible')
                    ->label(__('admin.fields.is_visible_public'))
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->defaultSort('created_at', 'desc')
            ->headerActions([
                CreateAction::make()
                    ->after(function ($record): void {
                        /** @var User $user */
                        $user = auth()->user();

                        Notification::make()
                            ->title(__('admin.notifications.new_comment'))
                            ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_SHOP_PRODUCTS_NOTIFICATIONS_NEW_COMMENT) ?? Heroicon::ChatBubbleBottomCenterText)
                            ->body(__('admin.notifications.new_comment_body', [
                                'customer' => $record->customer->name,
                                'product' => $record->commentable->name,
                            ]))
                            ->sendToDatabase($user);
                    }),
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
