<?php

namespace App\Filament\Resources\Forum\Medals;

use App\Enums\Forum\ForumMedalColor;
use App\Enums\Forum\ForumMedalCondition;
use App\Enums\Forum\ForumMedalIcon;
use App\Filament\Clusters\Forum\ForumPlayCluster;
use App\Filament\Resources\Forum\Medals\Pages\ManageMedals;
use App\Filament\Support\ForumAdmin;
use App\Filament\Support\ForumExtensionResource;
use App\Filament\Support\ForumPlayAdmin;
use App\Filament\Support\FrontI18nForm;
use App\Models\Forum\ForumMedal;
use BackedEnum;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MedalsResource extends ForumExtensionResource
{
    protected static string $labelKey = 'forum_play.admin_medals';

    protected static ?string $model = ForumMedal::class;

    protected static ?string $slug = 'forum/medals';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $cluster = ForumPlayCluster::class;

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    public static function frontI18nSpec(): array
    {
        return FrontI18nForm::forumSpec(true);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withCount('holders');
    }

    public static function form(Schema $schema): Schema
    {
        $isAuto = fn (Get $get): bool => $get('condition') !== ForumMedalCondition::Manual->value;

        return $schema->components([
            ForumAdmin::text('name', 60)->required(),
            ForumAdmin::text('description', 255),
            ForumPlayAdmin::select('icon', ForumMedalIcon::options())->default(ForumMedalIcon::Star->value),
            ForumPlayAdmin::select('color', ForumMedalColor::options())->default(ForumMedalColor::Gold->value),
            ForumPlayAdmin::select('condition', ForumMedalCondition::options())->default(ForumMedalCondition::Manual->value)->live(),
            ForumPlayAdmin::number('threshold')->minValue(fn (Get $get): int => $isAuto($get) ? 1 : 0),
            ForumAdmin::toggle('is_active'),
            ForumAdmin::number('sort'),
            FrontI18nForm::section(self::frontI18nSpec()),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ForumAdmin::column('name')->searchable(),
                ForumPlayAdmin::column('icon')->formatStateUsing(fn (string $state): string => ForumMedalIcon::tryFrom($state)?->glyph() ?? $state),
                ForumPlayAdmin::column('color')->formatStateUsing(fn (string $state): string => ForumMedalColor::options()[$state] ?? $state),
                ForumPlayAdmin::column('condition')->badge()->formatStateUsing(fn (string $state): string => ForumMedalCondition::tryFrom($state)?->label() ?? $state),
                ForumPlayAdmin::column('threshold'),
                ForumPlayAdmin::column('holders_count', 'holders'),
                ForumAdmin::flag('is_active'),
            ])
            ->filters([
                SelectFilter::make('condition')->label(ForumPlayAdmin::label('condition'))->options(ForumMedalCondition::options()),
            ])
            ->defaultSort('sort')
            ->recordActions([
                ForumPlayAdmin::grantMedalAction(true),
                ...ForumAdmin::crudActions(self::frontI18nSpec()),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageMedals::route('/')];
    }
}
