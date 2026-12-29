<?php

namespace App\Filament\Resources\Forum\Groups;

use App\Filament\Clusters\Forum\ForumMembersCluster;
use App\Filament\Concerns\GatesAppModule;
use App\Filament\Resources\Forum\Groups\Pages\ManageForumGroups;
use App\Filament\Support\ForumAdmin;
use App\Filament\Support\FrontI18nForm;
use App\Models\Forum\ForumGroup;
use App\Models\Shop\ShopCustomerGroup;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ForumGroupResource extends Resource
{
    use GatesAppModule;

    protected static string $appModule = 'forum';

    protected static string $appNavKey = 'forum_groups';

    protected static string $permissionPrefix = 'forum';

    protected static ?string $model = ForumGroup::class;

    protected static ?string $slug = 'forum/groups';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $cluster = ForumMembersCluster::class;

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    public static function frontI18nSpec(): array
    {
        return FrontI18nForm::forumSpec();
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('shopCustomerGroup')->withCount('profiles');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            ForumAdmin::text('name')->required(),
            ForumAdmin::toggle('is_level')->helperText(ForumAdmin::label('is_level_help')),
            ForumAdmin::number('min_exp'),
            ForumAdmin::number('sort'),
            ForumAdmin::toggle('can_view'),
            ForumAdmin::toggle('can_post'),
            ForumAdmin::toggle('can_reply'),
            ForumAdmin::toggle('can_upload'),
            ForumAdmin::toggle('can_message'),
            ForumAdmin::toggle('can_attach'),
            ForumAdmin::toggle('can_rate'),
            ForumAdmin::number('daily_thread_limit')->helperText(ForumAdmin::label('unlimited_help')),
            ForumAdmin::number('daily_reply_limit')->helperText(ForumAdmin::label('unlimited_help')),
            ForumAdmin::select('shop_customer_group_id', [])
                ->options(fn (): array => ShopCustomerGroup::query()->orderBy('sort')->pluck('name', 'id')->all())
                ->helperText(ForumAdmin::label('shop_group_help')),
            FrontI18nForm::section(self::frontI18nSpec()),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ForumAdmin::column('name')->searchable(),
                ForumAdmin::flag('is_level'),
                ForumAdmin::column('min_exp')->sortable(),
                ForumAdmin::flag('can_post'),
                ForumAdmin::flag('can_reply'),
                ForumAdmin::flag('can_upload')->toggleable(isToggledHiddenByDefault: true),
                ForumAdmin::flag('can_message')->toggleable(isToggledHiddenByDefault: true),
                ForumAdmin::flag('can_attach')->toggleable(isToggledHiddenByDefault: true),
                ForumAdmin::flag('can_rate')->toggleable(isToggledHiddenByDefault: true),
                ForumAdmin::column('daily_thread_limit')->toggleable(isToggledHiddenByDefault: true),
                ForumAdmin::column('daily_reply_limit')->toggleable(isToggledHiddenByDefault: true),
                ForumAdmin::column('shopCustomerGroup.name', 'shop_customer_group_id'),
                ForumAdmin::column('profiles_count', 'members'),
            ])
            ->defaultSort('sort')
            ->recordActions(ForumAdmin::crudActions(self::frontI18nSpec()));
    }

    public static function getPages(): array
    {
        return ['index' => ManageForumGroups::route('/')];
    }
}
