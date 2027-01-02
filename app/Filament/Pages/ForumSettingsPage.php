<?php

namespace App\Filament\Pages;

use App\Filament\Clusters\Forum\ForumCommerceCluster;
use App\Filament\Support\ForumAdmin;
use App\Filament\Support\ForumSettingsSections\CommerceSettings;
use App\Filament\Support\ForumSettingsSections\ContentSettings;
use App\Filament\Support\ForumSettingsSections\PlaySettings;
use App\Filament\Support\ForumSettingsSections\SocialSettings;
use App\Support\AppModules;
use App\Support\Forum\ForumSettings;
use App\Support\Forum\Social\ForumMessagePolicy;
use App\Support\SiteAdminMenus;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\Foundation\Support\ClusterSubMenuAccess;
use UnitEnum;

/**
 * @property Schema $form
 */
class ForumSettingsPage extends Page
{
    protected static string $appModule = 'forum';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $slug = 'forum-settings';

    protected static ?string $cluster = ForumCommerceCluster::class;

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.forum-settings';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public static function isDiscovered(): bool
    {
        return AppModules::hasForum() && parent::isDiscovered();
    }

    public static function canAccess(): bool
    {
        $user = FoundationConfig::authUser();

        return AppModules::hasForum()
            && $user instanceof AdminUser
            && $user->hasPermission('forum.view')
            && ClusterSubMenuAccess::allows($user, static::class);
    }

    public static function getNavigationLabel(): string
    {
        return (string) __('admin.nav.forum_settings');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        if (filled(static::getCluster())) {
            return null;
        }

        return (string) __('admin.group.forum');
    }

    public function getTitle(): string
    {
        return static::getNavigationLabel();
    }

    public function mount(): void
    {
        $this->form->fill(ForumSettings::all());
    }

    public function form(Schema $schema): Schema
    {
        $modes = [ForumSettings::REVIEW_OFF, ForumSettings::REVIEW_THREADS, ForumSettings::REVIEW_ALL];

        return $schema
            ->columns(1)
            ->components([
                $this->section('section_general', [
                    ForumAdmin::select('review_mode', ForumAdmin::options('review', $modes))->required(),
                    ForumAdmin::number('review_below_exp')->helperText(ForumAdmin::label('off_help')),
                    ForumAdmin::toggle('guest_can_view'),
                    ForumAdmin::toggle('checkin_enabled'),
                    ForumAdmin::toggle('poll_enabled'),
                    ForumAdmin::toggle('group_discount_enabled'),
                ]),
                $this->section('section_credit', [
                    ForumAdmin::number('credit_thread'),
                    ForumAdmin::number('credit_reply'),
                    ForumAdmin::number('credit_checkin'),
                    ForumAdmin::number('credit_digest'),
                    ForumAdmin::number('credit_daily_cap')->helperText(ForumAdmin::label('unlimited_help')),
                    ForumAdmin::toggle('credit_clawback_on_delete'),
                ]),
                $this->section('section_redeem', [
                    ForumAdmin::toggle('credit_redeem_enabled', false)->helperText(ForumAdmin::label('redeem_help'))->columnSpanFull(),
                    ForumAdmin::number('credit_redeem_rate', 100)->minValue(1)->helperText(ForumAdmin::label('redeem_rate_help')),
                    ForumAdmin::number('credit_redeem_max_percent', 30, 100)->suffix('%'),
                ]),
                $this->section('section_exp', [
                    ForumAdmin::number('exp_thread'),
                    ForumAdmin::number('exp_reply'),
                    ForumAdmin::number('exp_checkin'),
                    ForumAdmin::number('exp_digest'),
                    ForumAdmin::number('exp_order_per_yuan'),
                ]),
                $this->section('section_paid', [
                    ForumAdmin::toggle('paid_thread_enabled')->columnSpanFull(),
                    ForumAdmin::number('paid_thread_min_exp'),
                    ForumAdmin::number('paid_thread_max_price', 500)->helperText(ForumAdmin::label('unlimited_help')),
                    ForumAdmin::number('paid_thread_author_percent', 70, 100)->suffix('%')->helperText(ForumAdmin::label('author_share_help')),
                ]),
                ...SocialSettings::sections(),
                ...ContentSettings::sections(),
                ...PlaySettings::sections(),
                ...CommerceSettings::sections(),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $user = FoundationConfig::authUser();
        abort_unless(AppModules::hasForum() && $user instanceof AdminUser && $user->hasPermission('forum.update'), 403);

        $messagesWereOn = ForumMessagePolicy::enabled();
        ForumSettings::save($this->form->getState());
        if ($messagesWereOn !== ForumMessagePolicy::enabled()) {
            SiteAdminMenus::sync();
        }

        Notification::make()->title(__('admin.site.saved'))->success()->send();
    }

    private function section(string $key, array $fields): Section
    {
        return Section::make(ForumAdmin::label($key))->columns(2)->schema($fields);
    }
}
