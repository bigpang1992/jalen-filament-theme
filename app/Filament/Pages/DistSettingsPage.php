<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Clusters\Shop\ShopDistributionCluster;
use App\Models\Distribution\DistSetting;
use App\Support\AppModules;
use App\Support\Distribution\DistributionSettings;
use App\Support\TableExists;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\Foundation\Support\ClusterSubMenuAccess;

/**
 * 纯商城分销总设置页。
 *
 * @property Schema $form
 */
final class DistSettingsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $cluster = ShopDistributionCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?string $slug = 'shop/distribution/settings';

    protected static ?int $navigationSort = 1;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = FoundationConfig::authUser();

        return AppModules::hasStorefront()
            && $user instanceof AdminUser
            && $user->hasPermission('shop.update')
            && ClusterSubMenuAccess::allows($user, static::class);
    }

    public static function getNavigationLabel(): string
    {
        return (string) __('distribution.nav.settings');
    }

    public function getTitle(): string
    {
        return (string) __('distribution.nav.settings');
    }

    public function mount(): void
    {
        $this->form->fill(DistributionSettings::current()->attributesToArray());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('基础开关与归因')
                    ->columns(2)
                    ->schema([
                        Toggle::make('enabled')->label('启用商城分销')->columnSpanFull(),
                        Toggle::make('auto_become_distributor')->label('注册会员自动成为推广员'),
                        Toggle::make('self_buy_enabled')->label('允许自购返佣'),
                        Select::make('bind_mode')
                            ->label('上下级绑定时机')
                            ->options(['register' => '注册时绑定', 'first_order' => '首单支付时绑定'])
                            ->required(),
                        Select::make('attribution_mode')
                            ->label('推广链接归因策略')
                            ->options(['last' => '末推优先', 'first' => '首推优先'])
                            ->required(),
                        TextInput::make('cookie_days')->label('归因有效期（天）')->numeric()->minValue(1)->maxValue(365)->required(),
                        TextInput::make('settle_days')->label('签收后结算冻结期（天）')->numeric()->minValue(0)->maxValue(180)->required(),
                    ]),
                Section::make('分佣封顶与区域代理')
                    ->columns(2)
                    ->schema([
                        Select::make('base_mode')
                            ->label('分佣计算基数')
                            ->options(['net' => '商品实付净额（不含运费/税费）', 'profit' => '商品毛利（净额 - 成本价）'])
                            ->required(),
                        TextInput::make('max_payout_rate')->label('极差总拨出封顶 (%)')->numeric()->minValue(0)->maxValue(80)->required(),
                        TextInput::make('peer_bonus_rate')->label('平级奖封顶 (%)')->numeric()->minValue(0)->maxValue(20)->required(),
                        TextInput::make('peer_bonus_depth')->label('平级奖最大代数')->numeric()->minValue(0)->maxValue(10)->required(),
                        TextInput::make('region_max_rate')->label('区域代理总封顶 (%)')->numeric()->minValue(0)->maxValue(30)->required(),
                    ]),
                Section::make('提现与美国税务')
                    ->columns(2)
                    ->schema([
                        TextInput::make('min_withdraw')->label('最低提现金额')->numeric()->minValue(1)->required(),
                        TextInput::make('daily_withdraw_limit')->label('单日提现上限（0 为不限）')->numeric()->minValue(0)->default(0)->required(),
                        TextInput::make('withdraw_fee_rate')->label('提现手续费 (%)')->numeric()->minValue(0)->maxValue(20)->required(),
                        TextInput::make('tax_threshold')->label('1099-NEC 年度阈值 ($)')->numeric()->minValue(0)->required(),
                        Toggle::make('allow_transfer_to_wallet')->label('允许佣金转入商城消费余额'),
                        Toggle::make('require_tax_over_threshold')->label('超阈值未验税拦截外部提现'),
                        Toggle::make('allow_group_buy')->label('拼团订单参与分销分佣'),
                        Toggle::make('allow_seckill')->label('秒杀订单参与分销分佣'),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')
                            ->label(__('admin.actions.save'))
                            ->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        if (! TableExists::has('dist_settings')) {
            return;
        }
        $data = $this->form->getState();
        $row = DistSetting::query()->orderBy('id')->first();
        if ($row) {
            $row->fill($data)->save();
        } else {
            DistSetting::query()->create($data);
        }

        Notification::make()->title('分销设置已保存')->success()->send();
    }
}
