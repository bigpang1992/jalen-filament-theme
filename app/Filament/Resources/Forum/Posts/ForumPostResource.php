<?php

namespace App\Filament\Resources\Forum\Posts;

use App\Filament\Clusters\Forum\ForumContentCluster;
use App\Filament\Concerns\GatesAppModule;
use App\Filament\Resources\Forum\Posts\Pages\ManageForumPosts;
use App\Filament\Support\ForumAdmin;
use App\Filament\Support\ForumPlayAdmin;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumThread;
use App\Support\Forum\ForumContent;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ForumPostResource extends Resource
{
    use GatesAppModule;

    protected static string $appModule = 'forum';

    protected static string $appNavKey = 'forum_posts';

    protected static string $permissionPrefix = 'forum';

    protected static ?string $model = ForumPost::class;

    protected static ?string $slug = 'forum/posts';

    protected static ?string $cluster = ForumContentCluster::class;

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleOvalLeft;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = once(fn (): int => ForumPost::query()->where('is_first', false)->where('status', ForumThread::PENDING)->count());

        return $count > 0 ? (string) $count : null;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('is_first', false)->with(['thread', 'author.forumProfile']);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('thread.title')->label(ForumAdmin::label('thread')),
            TextEntry::make('author.forumProfile.username')->label(ForumAdmin::label('author')),
            TextEntry::make('body')->label(ForumAdmin::label('body'))->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        $statuses = [ForumThread::PENDING, ForumThread::PUBLISHED, ForumThread::REJECTED, ForumThread::DELETED];

        return $table
            ->columns([
                ForumAdmin::column('thread.title', 'thread')->limit(20)->searchable(),
                ForumAdmin::column('floor'),
                ForumAdmin::column('author.forumProfile.username', 'author')->searchable(),
                ForumAdmin::column('body')->formatStateUsing(fn (string $state): string => ForumContent::plain($state, 30))->searchable(),
                ForumAdmin::statusColumn(),
                ForumAdmin::column('created_at')->dateTime('Y-m-d H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label(ForumAdmin::label('status'))->options(ForumAdmin::options('status', $statuses)),
                ForumPlayAdmin::trashFilter(),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                ViewAction::make(),
                ForumAdmin::moderationAction(false),
                ...ForumPlayAdmin::trashActions(),
            ])
            ->groupedBulkActions(ForumPlayAdmin::bulkActions(false));
    }

    public static function getPages(): array
    {
        return ['index' => ManageForumPosts::route('/')];
    }
}
