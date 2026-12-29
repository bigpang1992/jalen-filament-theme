<?php

namespace App\Filament\Resources\Forum\Props;

use App\Enums\Forum\ForumPropEffect;
use App\Filament\Clusters\Forum\ForumPlayCluster;
use App\Filament\Resources\Forum\Props\Pages\ManageProps;
use App\Filament\Support\ForumAdmin;
use App\Filament\Support\ForumExtensionResource;
use App\Filament\Support\ForumPlayAdmin;
use App\Filament\Support\FrontI18nForm;
use App\Models\Forum\ForumProp;
use App\Support\Forum\Play\Props\PropEffects;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PropsResource extends ForumExtensionResource
{
    protected static string $labelKey = 'forum_play.admin_props';

    protected static ?string $model = ForumProp::class;

    protected static ?string $slug = 'forum/props';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $cluster = ForumPlayCluster::class;

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    public static function frontI18nSpec(): array
    {
        return FrontI18nForm::forumSpec(true);
    }

    public static function form(Schema $schema): Schema
    {
        $isTimed = function (Get $get): bool {
            $effect = ForumPropEffect::tryFrom((string) $get('effect'));

            return $effect !== null && PropEffects::for($effect)->isTimed();
        };

        return $schema->components([
            ForumAdmin::text('name', 60)->required(),
            ForumAdmin::text('description', 255),
            ForumPlayAdmin::select('effect', ForumPropEffect::options())->default(ForumPropEffect::Bump->value)->live(),
            ForumPlayAdmin::number('price', 10, 1000000),
            ForumPlayAdmin::number('duration_hours', 24, 8760)->minValue(fn (Get $get): int => $isTimed($get) ? 1 : 0),
            ForumPlayAdmin::number('stock')->required(false)->default(null)->nullable()->helperText(ForumPlayAdmin::label('stock_help')),
            ForumPlayAdmin::number('daily_limit')->helperText(ForumAdmin::label('unlimited_help')),
            ForumPlayAdmin::number('min_exp'),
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
                ForumPlayAdmin::column('effect')->badge()->formatStateUsing(fn (string $state): string => ForumPropEffect::tryFrom($state)?->label() ?? $state),
                ForumPlayAdmin::column('price')->sortable(),
                ForumPlayAdmin::column('duration_hours'),
                ForumPlayAdmin::column('stock')->placeholder(ForumPlayAdmin::label('stock_unlimited')),
                ForumPlayAdmin::column('daily_limit'),
                ForumPlayAdmin::column('min_exp'),
                ForumAdmin::flag('is_active'),
            ])
            ->filters([
                SelectFilter::make('effect')->label(ForumPlayAdmin::label('effect'))->options(ForumPropEffect::options()),
            ])
            ->defaultSort('sort')
            ->recordActions([
                ForumAdmin::editWithI18n(self::frontI18nSpec()),
                DeleteAction::make()->before(function (DeleteAction $action, ForumProp $record): void {
                    if ($record->owners()->where('qty', '>', 0)->exists()) {
                        Notification::make()->title(ForumPlayAdmin::label('error_prop_in_use'))->danger()->send();
                        $action->cancel();
                    }
                }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageProps::route('/')];
    }
}
