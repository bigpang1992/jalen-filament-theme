<?php

namespace App\Filament\Resources\Forum\MessageReports;

use App\Enums\Forum\ForumMessageReportStatus;
use App\Filament\Clusters\Forum\ForumModerationCluster;
use App\Filament\Resources\Forum\MessageReports\Pages\ManageMessageReports;
use App\Filament\Support\ForumAdmin;
use App\Filament\Support\ForumExtensionResource;
use App\Models\Forum\ForumMessageReport;
use App\Support\Forum\Social\ForumMessagePolicy;
use App\Support\Forum\Social\ForumMessageReports;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** 只展示被举报的单条私信，不提供浏览会话的入口。 */
class MessageReportsResource extends ForumExtensionResource
{
    protected static string $labelKey = 'forum_social.admin_reports';

    protected static ?string $model = ForumMessageReport::class;

    protected static ?string $slug = 'forum/message-reports';

    protected static ?string $cluster = ForumModerationCluster::class;

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canAccess(): bool
    {
        return ForumMessagePolicy::enabled() && parent::canAccess();
    }

    public static function shouldRegisterNavigation(): bool
    {
        return ForumMessagePolicy::enabled() && parent::shouldRegisterNavigation();
    }

    public static function getNavigationBadge(): ?string
    {
        $count = once(fn (): int => ForumMessageReport::query()->where('status', ForumMessageReportStatus::Pending->value)->count());

        return $count > 0 ? (string) $count : null;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['message.sender', 'reporter']);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('message.sender.username')->label(self::t('admin_sender')),
            TextEntry::make('reporter.username')->label(self::t('admin_reporter')),
            TextEntry::make('message.body')->label(self::t('admin_message'))->columnSpanFull(),
            TextEntry::make('reason')->label(self::t('report_reason'))->columnSpanFull(),
            TextEntry::make('status')->label(self::t('admin_status'))->formatStateUsing(fn (ForumMessageReportStatus $state): string => self::t('status_'.$state->value)),
            TextEntry::make('note')->label(self::t('admin_note'))->placeholder('-'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('message.sender.username')->label(self::t('admin_sender'))->searchable(),
                TextColumn::make('message.body')->label(self::t('admin_message'))->limit(40),
                TextColumn::make('reporter.username')->label(self::t('admin_reporter')),
                TextColumn::make('reason')->label(self::t('report_reason'))->limit(40)->searchable(),
                TextColumn::make('status')
                    ->label(self::t('admin_status'))
                    ->badge()
                    ->formatStateUsing(fn (ForumMessageReportStatus $state): string => self::t('status_'.$state->value))
                    ->color(fn (ForumMessageReportStatus $state): string => match ($state) {
                        ForumMessageReportStatus::Pending => 'warning',
                        ForumMessageReportStatus::Resolved => 'success',
                        ForumMessageReportStatus::Rejected => 'gray',
                    }),
                TextColumn::make('note')->label(self::t('admin_note'))->limit(30)->toggleable(),
                TextColumn::make('created_at')->label(self::t('admin_created_at'))->dateTime('Y-m-d H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label(self::t('admin_status'))->options(self::options('status_', ForumMessageReportStatus::values())),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                ViewAction::make(),
                self::resolveAction(),
                self::dismissAction(),
            ]);
    }

    private static function resolveAction(): Action
    {
        return self::handleAction('resolve', 'danger')
            ->schema([
                Toggle::make('remove_message')->label(self::t('admin_remove_message'))->default(true),
                Select::make('sanction')->label(self::t('admin_sanction'))->options(self::options('sanction_', ForumMessageReports::SANCTIONS))->live(),
                TextInput::make('days')
                    ->label(self::t('admin_days'))
                    ->integer()
                    ->minValue(0)
                    ->maxValue(3650)
                    ->default(7)
                    ->required()
                    ->visible(fn (Get $get): bool => filled($get('sanction'))),
                self::noteField(),
            ])
            ->action(function (ForumMessageReport $record, array $data): void {
                abort_unless(static::canEdit($record), 403);
                $sanction = filled($data['sanction'] ?? null) ? (string) $data['sanction'] : null;
                self::notify(ForumMessageReports::resolve(
                    $record,
                    (bool) ($data['remove_message'] ?? false),
                    $sanction,
                    (int) ($data['days'] ?? 0),
                    $data['note'] ?? null,
                ));
            });
    }

    private static function dismissAction(): Action
    {
        return self::handleAction('dismiss', 'gray')
            ->schema([self::noteField()])
            ->action(function (ForumMessageReport $record, array $data): void {
                abort_unless(static::canEdit($record), 403);
                self::notify(ForumMessageReports::dismiss($record, $data['note'] ?? null));
            });
    }

    private static function handleAction(string $name, string $color): Action
    {
        return Action::make($name)
            ->label(self::t('admin_'.$name))
            ->color($color)
            ->visible(fn (ForumMessageReport $record): bool => $record->isPending() && static::canEdit($record));
    }

    private static function noteField(): TextInput
    {
        return TextInput::make('note')->label(self::t('admin_note'))->maxLength(255);
    }

    private static function notify(bool $done): void
    {
        $notice = Notification::make()->title($done ? ForumAdmin::label('done') : self::t('admin_already_handled'));
        ($done ? $notice->success() : $notice->warning())->send();
    }

    /**
     * @param  list<string>  $values
     * @return array<string, string>
     */
    private static function options(string $prefix, array $values): array
    {
        return array_combine($values, array_map(fn (string $value): string => self::t($prefix.$value), $values));
    }

    private static function t(string $key): string
    {
        return (string) __('forum_social.'.$key);
    }

    public static function getPages(): array
    {
        return ['index' => ManageMessageReports::route('/')];
    }
}
