<?php

namespace App\Filament\Resources\Forum\Revisions;

use App\Filament\Clusters\Forum\ForumContentCluster;
use App\Filament\Resources\Forum\Revisions\Pages\ManageRevisions;
use App\Filament\Support\ForumExtensionResource;
use App\Models\Forum\ForumPostRevision;
use App\Support\Forum\ForumContent;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class RevisionsResource extends ForumExtensionResource
{
    protected static string $labelKey = 'forum_content.admin_revisions';

    protected static ?string $model = ForumPostRevision::class;

    protected static ?string $slug = 'forum/revisions';

    protected static ?string $cluster = ForumContentCluster::class;

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['post.thread', 'editor.forumProfile']);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('post.thread.title')->label(__('forum_content.admin_thread')),
            TextEntry::make('post.floor')->label(__('forum_content.admin_floor')),
            TextEntry::make('editor.forumProfile.username')->label(__('forum_content.admin_editor')),
            TextEntry::make('created_at')->label(__('forum_content.admin_created_at'))->dateTime('Y-m-d H:i'),
            TextEntry::make('title')->label(__('forum_content.admin_old_title'))->columnSpanFull(),
            TextEntry::make('body')->label(__('forum_content.admin_old_body'))->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('post.thread.title')->label(__('forum_content.admin_thread'))->searchable()->limit(24),
                TextColumn::make('post.floor')->label(__('forum_content.admin_floor')),
                TextColumn::make('editor.forumProfile.username')->label(__('forum_content.admin_editor'))->searchable(),
                TextColumn::make('body')->label(__('forum_content.admin_old_body'))->formatStateUsing(fn (string $state): string => ForumContent::plain($state, 30)),
                TextColumn::make('created_at')->label(__('forum_content.admin_created_at'))->dateTime('Y-m-d H:i')->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                ViewAction::make()->authorize(fn (ForumPostRevision $record): bool => static::canView($record)),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageRevisions::route('/')];
    }
}
