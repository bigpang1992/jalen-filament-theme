<?php

namespace App\Filament\Resources\Forum\Attachments;

use App\Filament\Clusters\Forum\ForumContentCluster;
use App\Filament\Resources\Forum\Attachments\Pages\ManageAttachments;
use App\Filament\Support\ForumExtensionResource;
use App\Models\Forum\ForumAttachment;
use App\Support\Forum\Content\ForumAttachments;
use App\Support\Forum\Content\ForumAttachmentSettings;
use App\Support\Forum\Content\ForumContentInput;
use App\Support\Forum\ForumSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Jalen\FilamentTheme\Foundation\FoundationConfig;

class AttachmentsResource extends ForumExtensionResource
{
    protected static string $labelKey = 'forum_content.admin_attachments';

    protected static ?string $model = ForumAttachment::class;

    protected static ?string $slug = 'forum/attachments';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $cluster = ForumContentCluster::class;

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaperClip;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['thread', 'author.forumProfile']);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('name')->label(__('forum_content.admin_file_name'))->columnSpanFull(),
            TextEntry::make('thread.title')->label(__('forum_content.admin_thread')),
            TextEntry::make('author.forumProfile.username')->label(__('forum_content.admin_author')),
            TextEntry::make('mime')->label(__('forum_content.admin_mime')),
            TextEntry::make('size')->label(__('forum_content.admin_size'))->formatStateUsing(fn (ForumAttachment $record): string => $record->sizeLabel()),
            TextEntry::make('credit_cost')->label(__('forum_content.attachment_cost')),
            TextEntry::make('min_exp')->label(__('forum_content.attachment_min_exp')),
            TextEntry::make('downloads')->label(__('forum_content.admin_downloads')),
            TextEntry::make('created_at')->label(__('forum_content.admin_created_at'))->dateTime('Y-m-d H:i'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('forum_content.admin_file_name'))->searchable()->limit(30),
                TextColumn::make('thread.title')->label(__('forum_content.admin_thread'))->searchable()->limit(20),
                TextColumn::make('author.forumProfile.username')->label(__('forum_content.admin_author'))->searchable(),
                TextColumn::make('size')->label(__('forum_content.admin_size'))->formatStateUsing(fn (ForumAttachment $record): string => $record->sizeLabel())->sortable(),
                TextColumn::make('credit_cost')->label(__('forum_content.attachment_cost'))->sortable(),
                TextColumn::make('downloads')->label(__('forum_content.admin_downloads'))->sortable(),
                TextColumn::make('created_at')->label(__('forum_content.admin_created_at'))->dateTime('Y-m-d H:i')->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                ViewAction::make()->authorize(fn (ForumAttachment $record): bool => static::canView($record)),
                self::settingsAction(),
                DeleteAction::make()
                    ->authorize(fn (ForumAttachment $record): bool => static::canDelete($record))
                    ->using(function (ForumAttachment $record): bool {
                        abort_unless(static::canDelete($record), 403);
                        ForumAttachments::delete($record);

                        return true;
                    }),
            ]);
    }

    private static function settingsAction(): Action
    {
        $allowed = fn (): bool => (bool) FoundationConfig::authUser()?->hasPermission('forum.update');

        return Action::make('attachment_settings')
            ->label(__('forum_common.attachment_edit'))
            ->icon('heroicon-o-adjustments-horizontal')
            ->authorize($allowed)
            ->visible($allowed)
            ->modalDescription(__('forum_common.attachment_edit_hint'))
            ->fillForm(fn (ForumAttachment $record): array => $record->only(['credit_cost', 'min_exp']))
            ->schema([
                TextInput::make('credit_cost')->label(__('forum_content.attachment_cost'))->integer()->minValue(0)
                    ->maxValue(fn (ForumAttachment $record): int => max(ForumSettings::int('attachment_max_cost'), $record->credit_cost))->required(),
                TextInput::make('min_exp')->label(__('forum_content.attachment_min_exp'))->integer()->minValue(0)
                    ->maxValue(ForumContentInput::EXP_MAX)->required(),
            ])
            ->action(function (ForumAttachment $record, array $data) use ($allowed): void {
                abort_unless($allowed(), 403);
                try {
                    ForumAttachmentSettings::update($record, (int) $data['credit_cost'], (int) $data['min_exp']);
                    Notification::make()->title(__('forum_common.attachment_saved'))->success()->send();
                } catch (ValidationException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();
                }
            });
    }

    public static function getPages(): array
    {
        return ['index' => ManageAttachments::route('/')];
    }
}
