<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Models\Forum\ForumMedal;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumThread;
use App\Models\Forum\ForumUserMedal;
use App\Support\Forum\ForumModeration;
use App\Support\Forum\Play\ForumBulkModeration;
use App\Support\Forum\Play\ForumMedals;
use App\Support\Forum\Play\ForumTrash;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Jalen\FilamentTheme\Foundation\FoundationConfig;

/** 互动扩展的后台字段与动作，主题和回复资源只在此接入。 */
final class ForumPlayAdmin
{
    public static function label(string $key, array $replace = []): string
    {
        return (string) __('forum_play.'.$key, $replace);
    }

    public static function column(string $name, ?string $key = null): TextColumn
    {
        return TextColumn::make($name)->label(self::label($key ?? $name));
    }

    public static function number(string $name, int $default = 0, int $max = 100000000): TextInput
    {
        return TextInput::make($name)->label(self::label($name))->integer()->minValue(0)->maxValue($max)->default($default)->required();
    }

    public static function select(string $name, array $options): Select
    {
        return Select::make($name)->label(self::label($name))->options($options)->required();
    }

    public static function can(string $ability = 'update'): bool
    {
        return (bool) FoundationConfig::authUser()?->hasPermission('forum.'.$ability);
    }

    public static function trashFilter(): Filter
    {
        return Filter::make('trash')
            ->label(self::label('trash'))
            ->toggle()
            ->query(fn (Builder $query): Builder => $query->where('status', ForumThread::DELETED));
    }

    /** @return list<Action> */
    public static function trashActions(): array
    {
        return [
            Action::make('restoreTrashed')
                ->label(self::label('mod_restore'))
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (ForumThread|ForumPost $record): bool => $record->status === ForumThread::DELETED && self::can())
                ->action(fn (ForumThread|ForumPost $record) => self::run('update', fn () => ForumBulkModeration::restoreRecord($record, ForumAdmin::actor()))),
            Action::make('purgeTrashed')
                ->label(self::label('mod_purge'))
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->requiresConfirmation()
                ->modalDescription(self::label('confirm_purge'))
                ->authorize(fn (): bool => self::can('delete'))
                ->visible(fn (ForumThread|ForumPost $record): bool => $record->status === ForumThread::DELETED)
                ->action(fn (ForumThread|ForumPost $record) => self::run('delete', fn () => ForumTrash::purge(ForumBulkModeration::postOf($record), ForumAdmin::actor()))),
        ];
    }

    /** @return list<BulkAction> */
    public static function bulkActions(bool $forThread): array
    {
        $actions = $forThread ? ForumModeration::THREAD_ACTIONS : ForumModeration::POST_ACTIONS;
        $options = [...ForumAdmin::options('mod', $actions), ForumTrash::RESTORE => self::label('mod_restore')];

        return [
            BulkAction::make('bulkModerate')
                ->label(self::label('bulk_moderate'))
                ->icon('heroicon-o-shield-check')
                ->visible(fn (): bool => self::can())
                ->schema([
                    Select::make('action')->label(ForumAdmin::label('action'))->options($options)->required()->live(),
                    Select::make('target_board_id')
                        ->label(ForumAdmin::label('target_board'))
                        ->options(fn (): array => ForumAdmin::boards())
                        ->visible(fn (Get $get): bool => $get('action') === ForumModeration::MOVE)
                        ->required(fn (Get $get): bool => $get('action') === ForumModeration::MOVE),
                    ForumAdmin::text('reason', 255),
                ])
                ->action(fn (Collection $records, array $data) => self::run('update', fn () => ForumBulkModeration::applyAsAdmin(
                    $records,
                    (string) $data['action'],
                    ForumAdmin::actor(),
                    $data['reason'] ?? null,
                    isset($data['target_board_id']) ? (int) $data['target_board_id'] : null,
                )))
                ->deselectRecordsAfterCompletion(),
        ];
    }

    public static function grantMedalAction(bool $fromMedal): Action
    {
        $fields = [ForumAdmin::memberSelect()->required(), TextInput::make('note')->label(self::label('note'))->maxLength(255)];
        if (! $fromMedal) {
            array_unshift($fields, Select::make('medal_id')
                ->label(self::label('medal'))
                ->options(fn (): array => ForumMedal::query()->active()->orderBy('sort')->orderBy('id')->limit(500)->pluck('name', 'id')->all())
                ->required());
        }

        return Action::make('grantMedal')
            ->label(self::label('grant_medal'))
            ->icon('heroicon-o-trophy')
            ->authorize(fn (): bool => self::can('create'))
            ->visible(fn (?ForumMedal $record = null): bool => $record === null || $record->is_active)
            ->schema($fields)
            ->action(fn (array $data, ?ForumMedal $record = null) => self::run('create', fn () => ForumMedals::grant(
                (int) ($fromMedal ? $record?->id : $data['medal_id']),
                (int) $data['customer_id'],
                ForumAdmin::actor()->adminId,
                $data['note'] ?? null,
            )));
    }

    public static function revokeMedalAction(): Action
    {
        return Action::make('revokeMedal')
            ->label(self::label('revoke_medal'))
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->requiresConfirmation()
            ->authorize(fn (): bool => self::can('delete'))
            ->visible(fn (ForumUserMedal $record): bool => $record->revoked_at === null)
            ->action(fn (ForumUserMedal $record) => self::run('delete', fn () => ForumMedals::revoke($record, ForumAdmin::actor()->adminId)));
    }

    private static function run(string $ability, Closure $callback): void
    {
        abort_unless(self::can($ability), 403);
        try {
            $callback();
            Notification::make()->title(ForumAdmin::label('done'))->success()->send();
        } catch (ValidationException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }
}
