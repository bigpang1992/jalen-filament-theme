<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Models\Forum\ForumBoard;
use App\Models\Forum\ForumGroup;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Support\Forum\ForumActor;
use App\Support\Forum\ForumBoards;
use App\Support\Forum\ForumModeration;
use App\Support\Forum\ForumSettings;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Jalen\FilamentTheme\Foundation\FoundationConfig;

/** 论坛后台共用的字段、列与管理动作。 */
final class ForumAdmin
{
    public static function label(string $key): string
    {
        return (string) __('admin.forum.'.$key);
    }

    /** 按 ForumSettings::DEFAULTS 的类型生成设置项，文案取自 $group.setting_{key}。 */
    public static function setting(string $group, string $key, ?int $max = null): TextInput|Toggle
    {
        $default = ForumSettings::DEFAULTS[$key];
        $label = (string) __($group.'.setting_'.$key);
        if (is_bool($default)) {
            return Toggle::make($key)->label($label)->default($default);
        }

        return TextInput::make($key)->label($label)->integer()->minValue(0)->maxValue($max ?? 100000000)->default($default)->required();
    }

    /** @param  list<string>  $keys */
    public static function settingsSection(string $group, array $keys): Section
    {
        return Section::make((string) __($group.'.settings_section'))
            ->columns(2)
            ->collapsible()
            ->schema(array_map(fn (string $key) => self::setting($group, $key), $keys));
    }

    public static function text(string $name, int $max = 80): TextInput
    {
        return TextInput::make($name)->label(self::label($name))->maxLength($max);
    }

    public static function number(string $name, int $default = 0, ?int $max = null): TextInput
    {
        return TextInput::make($name)
            ->label(self::label($name))
            ->integer()
            ->minValue(0)
            ->maxValue($max ?? 100000000)
            ->default($default)
            ->required();
    }

    public static function toggle(string $name, bool $default = true): Toggle
    {
        return Toggle::make($name)->label(self::label($name))->default($default);
    }

    public static function select(string $name, array $options): Select
    {
        return Select::make($name)->label(self::label($name))->options($options);
    }

    public static function column(string $name, ?string $label = null): TextColumn
    {
        return TextColumn::make($name)->label(self::label($label ?? $name));
    }

    public static function flag(string $name): IconColumn
    {
        return IconColumn::make($name)->label(self::label($name))->boolean();
    }

    /**
     * @param  list<string>  $values
     * @return array<string, string>
     */
    public static function options(string $prefix, array $values): array
    {
        $out = [];
        foreach ($values as $value) {
            $out[$value] = self::label($prefix.'_'.$value);
        }

        return $out;
    }

    public static function statusColumn(): TextColumn
    {
        return self::column('status')
            ->badge()
            ->formatStateUsing(fn (string $state): string => self::label('status_'.$state))
            ->color(fn (string $state): string => match ($state) {
                ForumThread::PUBLISHED, ForumProfile::ACTIVE, 'resolved' => 'success',
                ForumThread::PENDING, ForumProfile::MUTED => 'warning',
                default => 'danger',
            });
    }

    /** @return array<int, string> */
    public static function boards(bool $postableOnly = true, ?int $maxDepth = null): array
    {
        return ForumBoards::all()
            ->filter(fn (ForumBoard $board): bool => (! $postableOnly || ! $board->isCategory())
                && ($maxDepth === null || $board->depth <= $maxDepth))
            ->mapWithKeys(fn (ForumBoard $board): array => [
                $board->id => implode(' / ', array_map(fn (ForumBoard $node): string => (string) $node->name, ForumBoards::chain($board))),
            ])
            ->all();
    }

    /** @return array<int, string> */
    public static function groups(): array
    {
        return once(fn (): array => ForumGroup::query()->orderBy('sort')->orderBy('id')->pluck('name', 'id')->all());
    }

    public static function memberSelect(string $name = 'customer_id'): Select
    {
        return Select::make($name)
            ->label(self::label('member'))
            ->searchable()
            ->getSearchResultsUsing(fn (string $search): array => ForumProfile::query()
                ->where('username', 'like', '%'.$search.'%')
                ->limit(30)
                ->pluck('username', 'customer_id')
                ->all())
            ->getOptionLabelUsing(fn ($value): ?string => ForumProfile::query()->where('customer_id', $value)->value('username'))
            ->options(fn (): array => ForumProfile::query()->orderByDesc('id')->limit(30)->pluck('username', 'customer_id')->all());
    }

    public static function editWithI18n(array $spec): EditAction
    {
        return EditAction::make()
            ->mutateRecordDataUsing(fn (array $data): array => FrontI18nForm::unpackFill($data, $spec))
            ->mutateDataUsing(fn (array $data, Model $record): array => FrontI18nForm::packSave($data, $spec, $record->getAttribute('i18n')));
    }

    /** @return list<Action> */
    public static function crudActions(?array $spec = null): array
    {
        return [
            $spec === null ? EditAction::make() : self::editWithI18n($spec),
            DeleteAction::make(),
        ];
    }

    public static function actor(): ForumActor
    {
        return new ForumActor(adminId: (int) FoundationConfig::authUser()?->getKey());
    }

    public static function moderationAction(bool $forThread): Action
    {
        $actions = $forThread ? ForumModeration::THREAD_ACTIONS : ForumModeration::POST_ACTIONS;

        return Action::make('moderate')
            ->label(self::label('moderate'))
            ->icon('heroicon-o-shield-check')
            ->visible(fn (Model $record): bool => $record->getAttribute('status') !== ForumThread::DELETED
                && (bool) FoundationConfig::authUser()?->hasPermission('forum.update'))
            ->schema([
                Select::make('action')->label(self::label('action'))->options(self::options('mod', $actions))->required()->live(),
                Select::make('target_board_id')
                    ->label(self::label('target_board'))
                    ->options(fn (): array => self::boards())
                    ->visible(fn ($get): bool => $get('action') === ForumModeration::MOVE)
                    ->required(fn ($get): bool => $get('action') === ForumModeration::MOVE),
                self::text('reason', 255),
            ])
            ->action(function (Model $record, array $data): void {
                abort_unless((bool) FoundationConfig::authUser()?->hasPermission('forum.update'), 403);
                self::runModeration($record, $data);
            });
    }

    /** @param  array<string, mixed>  $data */
    private static function runModeration(Model $record, array $data): void
    {
        try {
            if ($record instanceof ForumThread) {
                ForumModeration::applyToThread($record, $data['action'], self::actor(), $data['reason'] ?? null, isset($data['target_board_id']) ? (int) $data['target_board_id'] : null);
            } elseif ($record instanceof ForumPost) {
                ForumModeration::applyToPost($record, $data['action'], self::actor(), $data['reason'] ?? null);
            }
            Notification::make()->title(self::label('done'))->success()->send();
        } catch (ValidationException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }
}
