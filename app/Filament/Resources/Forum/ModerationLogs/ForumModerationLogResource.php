<?php

namespace App\Filament\Resources\Forum\ModerationLogs;

use App\Filament\Clusters\Forum\ForumModerationCluster;
use App\Filament\Concerns\GatesAppModule;
use App\Filament\Resources\Forum\ModerationLogs\Pages\ManageForumModerationLogs;
use App\Filament\Support\ForumAdmin;
use App\Models\Forum\ForumModerationLog;
use App\Support\Forum\ForumModeration;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ForumModerationLogResource extends Resource
{
    use GatesAppModule;

    protected static string $appModule = 'forum';

    protected static string $appNavKey = 'forum_logs';

    protected static string $permissionPrefix = 'forum';

    protected static ?string $model = ForumModerationLog::class;

    protected static ?string $slug = 'forum/moderation-logs';

    protected static ?string $cluster = ForumModerationCluster::class;

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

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
        return parent::getEloquentQuery()->with(['board', 'thread', 'customer.forumProfile']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ForumAdmin::column('operator')->state(fn (ForumModerationLog $record): string => $record->admin_id
                    ? ForumAdmin::label('admin_operator').' #'.$record->admin_id
                    : (string) ($record->customer?->forumProfile->username ?? '-')),
                ForumAdmin::column('action')->badge()->formatStateUsing(fn (string $state): string => ForumAdmin::label('mod_'.$state)),
                ForumAdmin::column('board.name', 'board_id'),
                ForumAdmin::column('thread.title', 'thread')->limit(30),
                ForumAdmin::column('reason')->limit(40),
                ForumAdmin::column('created_at')->dateTime('Y-m-d H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('action')->label(ForumAdmin::label('action'))->options(ForumAdmin::options('mod', ForumModeration::THREAD_ACTIONS)),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageForumModerationLogs::route('/')];
    }
}
