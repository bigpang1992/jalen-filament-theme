<?php

namespace App\Filament\Resources\Forum\Reports;

use App\Filament\Clusters\Forum\ForumModerationCluster;
use App\Filament\Concerns\GatesAppModule;
use App\Filament\Resources\Forum\Reports\Pages\ManageForumReports;
use App\Filament\Support\ForumAdmin;
use App\Models\Forum\ForumReport;
use App\Support\Forum\ForumContent;
use App\Support\Forum\ForumModeration;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ForumReportResource extends Resource
{
    use GatesAppModule;

    protected static string $appModule = 'forum';

    protected static string $appNavKey = 'forum_reports';

    protected static string $permissionPrefix = 'forum';

    protected static ?string $model = ForumReport::class;

    protected static ?string $slug = 'forum/reports';

    protected static ?string $cluster = ForumModerationCluster::class;

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFlag;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = once(fn (): int => ForumReport::query()->where('status', ForumReport::PENDING)->count());

        return $count > 0 ? (string) $count : null;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['post.thread', 'customer.forumProfile']);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('post.thread.title')->label(ForumAdmin::label('thread')),
            TextEntry::make('reason')->label(ForumAdmin::label('reason')),
            TextEntry::make('post.body')->label(ForumAdmin::label('body'))->columnSpanFull(),
            TextEntry::make('note')->label(ForumAdmin::label('note'))->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        $statuses = ForumAdmin::options('status', [ForumReport::PENDING, ForumReport::RESOLVED, ForumReport::REJECTED]);

        return $table
            ->columns([
                ForumAdmin::column('post.thread.title', 'thread')->limit(30),
                ForumAdmin::column('post.body', 'body')->formatStateUsing(fn (?string $state): string => ForumContent::plain((string) $state, 40)),
                ForumAdmin::column('customer.forumProfile.username', 'reporter'),
                ForumAdmin::column('reason')->limit(40)->searchable(),
                ForumAdmin::statusColumn(),
                ForumAdmin::column('created_at')->dateTime('Y-m-d H:i')->sortable(),
            ])
            ->filters([SelectFilter::make('status')->label(ForumAdmin::label('status'))->options($statuses)])
            ->defaultSort('id', 'desc')
            ->recordActions([
                ViewAction::make(),
                self::handleAction(ForumReport::RESOLVED),
                self::handleAction(ForumReport::REJECTED),
            ]);
    }

    private static function handleAction(string $status): Action
    {
        $resolve = $status === ForumReport::RESOLVED;

        return Action::make('report_'.$status)
            ->label(ForumAdmin::label($resolve ? 'resolve' : 'dismiss'))
            ->color($resolve ? 'danger' : 'gray')
            ->visible(fn (ForumReport $record): bool => $record->status === ForumReport::PENDING && static::canEdit($record))
            ->schema(array_filter([
                ForumAdmin::text('note', 255),
                $resolve ? Toggle::make('delete_post')->label(ForumAdmin::label('delete_post'))->default(true) : null,
            ]))
            ->action(function (ForumReport $record, array $data) use ($status): void {
                abort_unless(static::canEdit($record), 403);
                DB::transaction(function () use ($record, $data, $status): void {
                    $record = ForumReport::query()->lockForUpdate()->find($record->id);
                    if (! $record || $record->status !== ForumReport::PENDING) {
                        return;
                    }
                    $record->update(['status' => $status, 'note' => $data['note'] ?? null]);
                    if ($status === ForumReport::RESOLVED && ! empty($data['delete_post']) && $record->post) {
                        ForumModeration::applyToPost($record->post, ForumModeration::DELETE, ForumAdmin::actor(), $data['note'] ?? $record->reason);
                    }
                });
            });
    }

    public static function getPages(): array
    {
        return ['index' => ManageForumReports::route('/')];
    }
}
