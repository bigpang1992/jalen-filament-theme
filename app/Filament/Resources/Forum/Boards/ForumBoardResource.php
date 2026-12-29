<?php

namespace App\Filament\Resources\Forum\Boards;

use App\Filament\Clusters\Forum\ForumStructureCluster;
use App\Filament\Concerns\GatesAppModule;
use App\Filament\Resources\Forum\Boards\Pages\ManageForumBoards;
use App\Filament\Support\ForumAdmin;
use App\Filament\Support\FrontI18nForm;
use App\Models\Forum\ForumBoard;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ForumBoardResource extends Resource
{
    use GatesAppModule;

    protected static string $appModule = 'forum';

    protected static string $appNavKey = 'forum_boards';

    protected static string $permissionPrefix = 'forum';

    protected static ?string $model = ForumBoard::class;

    protected static ?string $slug = 'forum/boards';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $cluster = ForumStructureCluster::class;

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    public static function frontI18nSpec(): array
    {
        return FrontI18nForm::forumSpec(true);
    }

    public static function canDelete(Model $record): bool
    {
        if (! static::adminHasPermission('delete')) {
            return false;
        }
        if (! array_key_exists('threads_count', $record->getAttributes())) {
            $record->loadCount(['children', 'threads']);
        }

        return (int) $record->getAttribute('children_count') === 0
            && (int) $record->getAttribute('threads_count') === 0;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('parent')->withCount(['children', 'threads']);
    }

    public static function form(Schema $schema): Schema
    {
        $modes = [ForumBoard::ACCESS_PUBLIC, ForumBoard::ACCESS_MEMBER, ForumBoard::ACCESS_LEVEL, ForumBoard::ACCESS_GROUP];

        return $schema->components([
            ForumAdmin::select('parent_id', [])
                ->options(fn (?ForumBoard $record): array => array_diff_key(ForumAdmin::boards(false, ForumBoard::MAX_DEPTH - 1), [$record?->id => true]))
                ->helperText(ForumAdmin::label('parent_help')),
            ForumAdmin::text('name')->required(),
            ForumAdmin::text('slug')->required()->regex('/^[a-z0-9-]+$/')->unique(ignoreRecord: true),
            ForumAdmin::text('description', 255),
            ForumAdmin::select('access_mode', ForumAdmin::options('access', $modes))->default(ForumBoard::ACCESS_PUBLIC)->required()->live(),
            ForumAdmin::number('min_exp')->visible(fn (Get $get): bool => $get('access_mode') === ForumBoard::ACCESS_LEVEL),
            ForumAdmin::select('required_group_id', [])
                ->options(fn (): array => ForumAdmin::groups())
                ->visible(fn (Get $get): bool => $get('access_mode') === ForumBoard::ACCESS_GROUP)
                ->required(fn (Get $get): bool => $get('access_mode') === ForumBoard::ACCESS_GROUP),
            ForumAdmin::number('sort'),
            ForumAdmin::toggle('is_visible'),
            FrontI18nForm::section(self::frontI18nSpec()),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ForumAdmin::column('name')->searchable(),
                ForumAdmin::column('parent.name', 'parent_id'),
                ForumAdmin::column('depth')->formatStateUsing(fn ($state): string => ForumAdmin::label('depth_'.$state)),
                ForumAdmin::column('access_mode')->formatStateUsing(fn ($state): string => ForumAdmin::label('access_'.$state)),
                ForumAdmin::column('thread_count')->sortable(),
                ForumAdmin::column('post_count')->sortable()->toggleable(isToggledHiddenByDefault: true),
                ForumAdmin::flag('is_visible'),
                ForumAdmin::column('sort')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('sort')
            ->recordActions(ForumAdmin::crudActions(self::frontI18nSpec()));
    }

    public static function getPages(): array
    {
        return ['index' => ManageForumBoards::route('/')];
    }
}
