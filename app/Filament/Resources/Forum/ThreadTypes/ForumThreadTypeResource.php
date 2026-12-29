<?php

namespace App\Filament\Resources\Forum\ThreadTypes;

use App\Filament\Clusters\Forum\ForumStructureCluster;
use App\Filament\Concerns\GatesAppModule;
use App\Filament\Resources\Forum\ThreadTypes\Pages\ManageForumThreadTypes;
use App\Filament\Support\ForumAdmin;
use App\Filament\Support\FrontI18nForm;
use App\Models\Forum\ForumThreadType;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ForumThreadTypeResource extends Resource
{
    use GatesAppModule;

    protected static string $appModule = 'forum';

    protected static string $appNavKey = 'forum_types';

    protected static string $permissionPrefix = 'forum';

    protected static ?string $model = ForumThreadType::class;

    protected static ?string $slug = 'forum/thread-types';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $cluster = ForumStructureCluster::class;

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    public static function frontI18nSpec(): array
    {
        return FrontI18nForm::forumSpec();
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('board');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            ForumAdmin::select('board_id', [])->options(fn (): array => ForumAdmin::boards())->required(),
            ForumAdmin::text('name', 60)->required(),
            ForumAdmin::number('sort'),
            FrontI18nForm::section(self::frontI18nSpec()),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ForumAdmin::column('board.name', 'board_id'),
                ForumAdmin::column('name')->searchable(),
                ForumAdmin::column('sort')->sortable(),
            ])
            ->filters([
                SelectFilter::make('board_id')->label(ForumAdmin::label('board_id'))->options(fn (): array => ForumAdmin::boards()),
            ])
            ->recordActions(ForumAdmin::crudActions(self::frontI18nSpec()));
    }

    public static function getPages(): array
    {
        return ['index' => ManageForumThreadTypes::route('/')];
    }
}
