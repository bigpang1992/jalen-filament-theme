<?php

namespace App\Filament\Resources\Forum\MembershipPlans;

use App\Filament\Clusters\Forum\ForumCommerceCluster;
use App\Filament\Concerns\GatesAppModule;
use App\Filament\Resources\Forum\MembershipPlans\Pages\ManageForumMembershipPlans;
use App\Filament\Support\ForumAdmin;
use App\Filament\Support\FrontI18nForm;
use App\Models\Forum\ForumMembershipPlan;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ForumMembershipPlanResource extends Resource
{
    use GatesAppModule;

    protected static string $appModule = 'forum';

    protected static string $appNavKey = 'forum_plans';

    protected static string $permissionPrefix = 'forum';

    protected static ?string $model = ForumMembershipPlan::class;

    protected static ?string $slug = 'forum/membership-plans';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $cluster = ForumCommerceCluster::class;

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    public static function frontI18nSpec(): array
    {
        return FrontI18nForm::forumSpec(true);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('forumGroup')->withCount(['products', 'memberships']);
    }

    /** 已售出的套餐只能停用，删除会级联清掉会员已购权益。 */
    public static function canDelete(Model $record): bool
    {
        if (! static::adminHasPermission('delete')) {
            return false;
        }
        if (! array_key_exists('memberships_count', $record->getAttributes())) {
            $record->loadCount('memberships');
        }

        return (int) $record->getAttribute('memberships_count') === 0;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            ForumAdmin::text('name')->required(),
            ForumAdmin::text('description', 255),
            ForumAdmin::number('duration_days', 30, 36500)->minValue(1),
            ForumAdmin::select('forum_group_id', [])->options(fn (): array => ForumAdmin::groups()),
            ForumAdmin::number('shop_pay_percent', 100, 100)->minValue(1)->helperText(ForumAdmin::label('pay_percent_help')),
            ForumAdmin::toggle('free_paid_threads', false),
            ForumAdmin::toggle('is_active'),
            TextInput::make('priority')
                ->label(__('forum_commerce.plan_priority'))
                ->helperText(__('forum_commerce.plan_priority_help'))
                ->integer()
                ->minValue(0)
                ->maxValue(1000)
                ->default(0)
                ->required(),
            ForumAdmin::number('sort'),
            FrontI18nForm::section(self::frontI18nSpec()),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->description(ForumAdmin::label('plan_help'))
            ->columns([
                ForumAdmin::column('name')->searchable(),
                ForumAdmin::column('duration_days'),
                ForumAdmin::column('forumGroup.name', 'forum_group_id'),
                ForumAdmin::column('shop_pay_percent')->suffix('%'),
                ForumAdmin::flag('free_paid_threads'),
                TextColumn::make('priority')->label(__('forum_commerce.plan_priority'))->sortable(),
                ForumAdmin::column('products_count', 'linked_products'),
                ForumAdmin::flag('is_active'),
            ])
            ->defaultSort('sort')
            ->recordActions(ForumAdmin::crudActions(self::frontI18nSpec()));
    }

    public static function getPages(): array
    {
        return ['index' => ManageForumMembershipPlans::route('/')];
    }
}
