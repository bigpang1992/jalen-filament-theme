<?php

namespace App\Filament\Resources\Forum\Tags;

use App\Filament\Clusters\Forum\ForumStructureCluster;
use App\Filament\Resources\Forum\Tags\Pages\ManageTags;
use App\Filament\Support\ForumExtensionResource;
use App\Models\Forum\ForumTag;
use App\Support\Forum\Content\ForumTags;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class TagsResource extends ForumExtensionResource
{
    protected static string $labelKey = 'forum_content.admin_tags';

    protected static ?string $model = ForumTag::class;

    protected static ?string $slug = 'forum/tags';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $cluster = ForumStructureCluster::class;

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label(__('forum_content.admin_tag_name'))
                ->required()
                ->maxLength(ForumTag::NAME_MAX)
                ->dehydrateStateUsing(fn (?string $state): string => ForumTags::normalize((string) $state))
                ->rule(fn (?ForumTag $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                    $name = ForumTags::normalize((string) $value);
                    if ($name === '') {
                        $fail(__('forum_content.error_tag_invalid'));

                        return;
                    }
                    if (ForumTag::query()->where('name', $name)->when($record, fn ($query) => $query->whereKeyNot($record->id))->exists()) {
                        $fail(__('forum_content.error_tag_taken'));
                    }
                }),
            Toggle::make('is_active')->label(__('forum_content.admin_active')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('forum_content.admin_tag_name'))->searchable(),
                TextColumn::make('thread_count')->label(__('forum_content.admin_thread_count'))->sortable(),
                IconColumn::make('is_active')->label(__('forum_content.admin_active'))->boolean(),
                TextColumn::make('created_at')->label(__('forum_content.admin_created_at'))->dateTime('Y-m-d H:i')->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label(__('forum_content.admin_active')),
            ])
            ->defaultSort('thread_count', 'desc')
            ->recordActions([
                EditAction::make()->authorize(fn (ForumTag $record): bool => static::canEdit($record)),
                Action::make('toggle')
                    ->label(fn (ForumTag $record): string => __($record->is_active ? 'forum_content.admin_disable' : 'forum_content.admin_enable'))
                    ->icon('heroicon-o-power')
                    ->authorize(fn (ForumTag $record): bool => static::canEdit($record))
                    ->action(function (ForumTag $record): void {
                        abort_unless(static::canEdit($record), 403);
                        $record->forceFill(['is_active' => ! $record->is_active])->save();
                    }),
                DeleteAction::make()->authorize(fn (ForumTag $record): bool => static::canDelete($record)),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageTags::route('/')];
    }
}
