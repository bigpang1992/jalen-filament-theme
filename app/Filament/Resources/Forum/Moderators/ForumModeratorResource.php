<?php

namespace App\Filament\Resources\Forum\Moderators;

use App\Filament\Clusters\Forum\ForumMembersCluster;
use App\Filament\Concerns\GatesAppModule;
use App\Filament\Resources\Forum\Moderators\Pages\ManageForumModerators;
use App\Filament\Support\ForumAdmin;
use App\Models\Forum\ForumModerator;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

class ForumModeratorResource extends Resource
{
    use GatesAppModule;

    protected static string $appModule = 'forum';

    protected static string $appNavKey = 'forum_moderators';

    protected static string $permissionPrefix = 'forum';

    protected static ?string $model = ForumModerator::class;

    protected static ?string $slug = 'forum/moderators';

    protected static ?string $cluster = ForumMembersCluster::class;

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['board', 'customer.forumProfile']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            ForumAdmin::select('board_id', [])
                ->options(fn (): array => ForumAdmin::boards(false))
                ->helperText(ForumAdmin::label('moderator_help'))
                ->required(),
            ForumAdmin::memberSelect()
                ->required()
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('board_id', $get('board_id'))),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ForumAdmin::column('board.name', 'board_id')->searchable(),
                ForumAdmin::column('customer.forumProfile.username', 'member')->searchable(),
                ForumAdmin::column('created_at')->dateTime('Y-m-d H:i'),
            ])
            ->recordActions(ForumAdmin::crudActions());
    }

    public static function getPages(): array
    {
        return ['index' => ManageForumModerators::route('/')];
    }
}
