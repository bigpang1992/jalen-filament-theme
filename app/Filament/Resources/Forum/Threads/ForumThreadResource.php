<?php

namespace App\Filament\Resources\Forum\Threads;

use App\Filament\Clusters\Forum\ForumContentCluster;
use App\Filament\Concerns\GatesAppModule;
use App\Filament\Resources\Forum\Threads\Pages\ManageForumThreads;
use App\Filament\Support\ForumAdmin;
use App\Filament\Support\ForumCommerceAdmin;
use App\Filament\Support\ForumPlayAdmin;
use App\Models\Forum\ForumThread;
use App\Support\Forum\ForumPaidThreads;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ForumThreadResource extends Resource
{
    use GatesAppModule;

    protected static string $appModule = 'forum';

    protected static string $appNavKey = 'forum_threads';

    protected static string $permissionPrefix = 'forum';

    protected static ?string $model = ForumThread::class;

    protected static ?string $slug = 'forum/threads';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $cluster = ForumContentCluster::class;

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = once(fn (): int => ForumThread::query()->where('status', ForumThread::PENDING)->count());

        return $count > 0 ? (string) $count : null;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['board', 'author.forumProfile', 'firstPost']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            ForumAdmin::text('title', 120)->required()->columnSpanFull(),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('title')->label(ForumAdmin::label('title'))->columnSpanFull(),
            TextEntry::make('board.name')->label(ForumAdmin::label('board_id')),
            TextEntry::make('author.forumProfile.username')->label(ForumAdmin::label('author')),
            TextEntry::make('price')->label(ForumAdmin::label('price')),
            TextEntry::make('preview')->label(ForumAdmin::label('preview'))->columnSpanFull(),
            TextEntry::make('firstPost.body')->label(ForumAdmin::label('body'))->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        $statuses = [ForumThread::PENDING, ForumThread::PUBLISHED, ForumThread::REJECTED, ForumThread::DELETED];

        return $table
            ->columns([
                ForumAdmin::column('title')->searchable()->limit(24),
                ForumAdmin::column('board.name', 'board_id'),
                ForumAdmin::column('author.forumProfile.username', 'author')->searchable(),
                ForumAdmin::statusColumn(),
                ForumAdmin::flag('is_sticky')->toggleable(),
                ForumAdmin::flag('is_digest')->toggleable(),
                ForumAdmin::flag('is_closed')->toggleable(isToggledHiddenByDefault: true),
                ForumAdmin::column('price')->sortable()->toggleable(),
                ForumAdmin::column('reply_count')->sortable()->toggleable(isToggledHiddenByDefault: true),
                ForumAdmin::column('view_count')->sortable()->toggleable(isToggledHiddenByDefault: true),
                ForumAdmin::column('last_posted_at')->dateTime('Y-m-d H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label(ForumAdmin::label('status'))->options(ForumAdmin::options('status', $statuses)),
                SelectFilter::make('board_id')->label(ForumAdmin::label('board_id'))->options(fn (): array => ForumAdmin::boards()),
                TernaryFilter::make('is_digest')->label(ForumAdmin::label('is_digest')),
                ForumPlayAdmin::trashFilter(),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                ForumAdmin::moderationAction(true),
                ...ForumCommerceAdmin::threadActions(),
                ...ForumPlayAdmin::trashActions(),
                ViewAction::make(),
                EditAction::make()->after(fn (ForumThread $record) => ForumPaidThreads::syncProduct($record)),
            ])
            ->groupedBulkActions(ForumPlayAdmin::bulkActions(true));
    }

    public static function getPages(): array
    {
        return ['index' => ManageForumThreads::route('/')];
    }
}
