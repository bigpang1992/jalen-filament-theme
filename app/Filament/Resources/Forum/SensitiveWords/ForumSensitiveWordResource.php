<?php

namespace App\Filament\Resources\Forum\SensitiveWords;

use App\Filament\Clusters\Forum\ForumModerationCluster;
use App\Filament\Concerns\GatesAppModule;
use App\Filament\Resources\Forum\SensitiveWords\Pages\ManageForumSensitiveWords;
use App\Filament\Support\ForumAdmin;
use App\Models\Forum\ForumSensitiveWord;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ForumSensitiveWordResource extends Resource
{
    use GatesAppModule;

    protected static string $appModule = 'forum';

    protected static string $appNavKey = 'forum_words';

    protected static string $permissionPrefix = 'forum';

    protected static ?string $model = ForumSensitiveWord::class;

    protected static ?string $slug = 'forum/sensitive-words';

    protected static ?string $recordTitleAttribute = 'word';

    protected static ?string $cluster = ForumModerationCluster::class;

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNoSymbol;

    public static function form(Schema $schema): Schema
    {
        $actions = [ForumSensitiveWord::BLOCK, ForumSensitiveWord::REPLACE, ForumSensitiveWord::REVIEW];

        return $schema->components([
            ForumAdmin::text('word', 60)->required()->unique(ignoreRecord: true),
            ForumAdmin::select('action', ForumAdmin::options('word', $actions))->default(ForumSensitiveWord::REPLACE)->required()->live(),
            ForumAdmin::text('replacement', 60)->visible(fn (Get $get): bool => $get('action') === ForumSensitiveWord::REPLACE),
            ForumAdmin::toggle('is_active'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ForumAdmin::column('word')->searchable(),
                ForumAdmin::column('action')->formatStateUsing(fn (string $state): string => ForumAdmin::label('word_'.$state)),
                ForumAdmin::column('replacement'),
                ForumAdmin::flag('is_active'),
            ])
            ->recordActions(ForumAdmin::crudActions());
    }

    public static function getPages(): array
    {
        return ['index' => ManageForumSensitiveWords::route('/')];
    }
}
