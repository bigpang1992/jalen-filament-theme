<?php

namespace App\Providers;

use App\Contracts\AdminAlertPort;
use App\Contracts\AdminUrlResolver;
use App\Contracts\Distribution\PayoutGatewayPort;
use App\Contracts\ForumIdentityStatusPort;
use App\Contracts\ForumOrderRewardPort;
use App\Contracts\Shop\DigitalCatalogPort;
use App\Contracts\Shop\WalletLedgerPort;
use App\Contracts\TextModerationPort;
use App\Enums\OrderStatus;
use App\Events\Domain\OrderPaidDomainEvent;
use App\Listeners\BroadcastOrderPaidListener;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\UrlRedirect;
use App\Policies\OrderPolicy;
use App\Policies\UrlRedirectPolicy;
use App\Support\AiCs\AiCsLiveIndex;
use App\Support\AiCs\AiCsPrivateFacts;
use App\Support\AppModules;
use App\Support\Cms\CmsKnowledgeProvider;
use App\Support\Cms\CmsTemplateApplier;
use App\Support\Distribution\Payout\ManualPayoutGateway;
use App\Support\Feedback\FrontValidator;
use App\Support\Forum\ForumCatalog;
use App\Support\Forum\ForumIdentityStatusService;
use App\Support\Forum\ForumKnowledgeProvider;
use App\Support\Forum\ForumOrderRewardService;
use App\Support\Forum\ForumPrivateFactProvider;
use App\Support\Forum\ForumSettings;
use App\Support\Forum\ForumTextModerationService;
use App\Support\FrontBrand;
use App\Support\FrontDoctorChecks;
use App\Support\FrontLocale;
use App\Support\FrontPage\FrontPageComposers;
use App\Support\Landing\LandingKnowledgeProvider;
use App\Support\Landing\LandingTemplateApplier;
use App\Support\MarketRegion;
use App\Support\OfficialCatalog;
use App\Support\Shared\FilamentAdminAlertService;
use App\Support\Shared\FilamentAdminUrlResolver;
use App\Support\Shared\NullTextModerationService;
use App\Support\Shop\Payment\StripeChannel;
use App\Support\Shop\ShopDigitalCatalogService;
use App\Support\Shop\ShopKnowledgeProvider;
use App\Support\Shop\ShopPrivateFactProvider;
use App\Support\Shop\ShopWalletLedgerService;
use App\Support\Shop\SocialAuthService;
use App\Support\ShopCart;
use App\Support\ShopCatalog;
use App\Support\ShopNotifier;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use App\Support\TemplateApplier;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Jalen\FilamentTheme\Foundation\Commands\DoctorCommand;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminRole;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\Foundation\Models\SiteSetting;
use Laravel\Cashier\Cashier;
use Laravel\Pennant\Feature;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(AdminUrlResolver::class, FilamentAdminUrlResolver::class);
        $this->app->singleton(AdminAlertPort::class, FilamentAdminAlertService::class);
        $this->app->singleton(ForumOrderRewardPort::class, ForumOrderRewardService::class);
        $this->app->singleton(ForumIdentityStatusPort::class, ForumIdentityStatusService::class);
        $this->app->singleton(WalletLedgerPort::class, ShopWalletLedgerService::class);
        $this->app->singleton(DigitalCatalogPort::class, ShopDigitalCatalogService::class);
        $this->app->singleton(PayoutGatewayPort::class, ManualPayoutGateway::class);
        $this->app->bind(TextModerationPort::class, static function (): TextModerationPort {
            return AppModules::hasForum()
                ? new ForumTextModerationService
                : new NullTextModerationService;
        });

        $this->app->tag([
            CmsKnowledgeProvider::class,
            LandingKnowledgeProvider::class,
            ShopKnowledgeProvider::class,
            ForumKnowledgeProvider::class,
        ], AiCsLiveIndex::PROVIDER_TAG);

        $this->app->tag([
            ShopPrivateFactProvider::class,
            ForumPrivateFactProvider::class,
        ], AiCsPrivateFacts::PROVIDER_TAG);

        $this->app->tag([
            CmsTemplateApplier::class,
            LandingTemplateApplier::class,
        ], TemplateApplier::PROVIDER_TAG);

        if ($this->app->environment('local') && class_exists(\Laravel\Telescope\TelescopeServiceProvider::class)) {
            $this->app->register(\Laravel\Telescope\TelescopeServiceProvider::class);
            $this->app->register(TelescopeServiceProvider::class);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // 非测试环境默认禁止 migrate:fresh / migrate:refresh / migrate:reset / db:wipe，防止误删业务库；
        // 确需重建数据库时必须显式配置 app.allow_destructive_db（ALLOW_DESTRUCTIVE_DB=true）。
        DB::prohibitDestructiveCommands(
            ! $this->app->environment('testing')
            && ! (bool) config('app.allow_destructive_db', false)
        );

        $trustedProxies = config('security.trusted_proxies');
        if ($trustedProxies === '*') {
            TrustProxies::at('*');
        } elseif (is_string($trustedProxies) && trim($trustedProxies) !== '') {
            TrustProxies::at(array_values(array_filter(array_map('trim', explode(',', $trustedProxies)))));
        }

        AppModules::applyRuntimeConfig();
        URL::formatPathUsing(static fn (string $path): string => FrontLocale::withoutDefaultPrefix($path));
        config([
            'jalen-foundation.doctor_append' => static function (DoctorCommand $doctor, string $level): void {
                FrontDoctorChecks::append($doctor, $level);
            },
            'jalen-ai.locale_options' => FrontLocale::OPTIONS,
        ]);
        Event::listen(OrderPaidDomainEvent::class, BroadcastOrderPaidListener::class);

        AdminRole::saved(static function (): void {
            try {
                SiteRuntime::syncPermissions();
            } catch (\Throwable $e) {
                report($e);
            }
        });
        Gate::define('viewPulse', static function (mixed $user = null): bool {
            $admin = $user instanceof AdminUser ? $user : auth('admin')->user();

            return $admin instanceof AdminUser
                && ($admin->isSuperAdmin() || $admin->hasPermission('ops.view'));
        });

        Cashier::useCustomerModel(Customer::class);
        Gate::policy(UrlRedirect::class, UrlRedirectPolicy::class);
        Gate::policy(Order::class, OrderPolicy::class);

        Model::preventSilentlyDiscardingAttributes($this->app->environment('local'));
        Model::preventLazyLoading($this->app->environment('local'));
        Model::preventAccessingMissingAttributes($this->app->environment('local'));

        if (! $this->app->environment('testing')) {
            DB::whenQueryingForLongerThan(500, static function (Connection $connection, QueryExecuted $event): void {
                Log::warning('db.slow_query', [
                    'connection' => $connection->getName(),
                    'time_ms' => $event->time,
                    'sql' => mb_substr($event->sql, 0, 500),
                ]);
            });
        }

        Feature::define('shop-storefront', static fn (): bool => AppModules::hasStorefront());
        Feature::define('forum-community', static fn (): bool => AppModules::hasForum());
        Feature::define('ai-customer-service', static fn (): bool => AppModules::hasCustomerService());
        Feature::define('forum-credit-redeem', static fn (): bool => AppModules::hasForum() && ForumSettings::bool('credit_redeem_enabled'));
        Feature::define('market-overseas', static fn (): bool => MarketRegion::isOverseas());
        Feature::define('social-login', static fn (): bool => SocialAuthService::isEnabled());
        Feature::define('stripe-payments', static fn (): bool => (new StripeChannel((array) config('shop-payments.channels.stripe', [])))->isEnabled());
        Feature::define('realtime-broadcast', static fn (): bool => MarketRegion::isRealtimeEnabled());
        Feature::define('cookie-consent', static fn (): bool => MarketRegion::cookieConsentEnabled());

        FrontValidator::register();
        Paginator::defaultView('front.pagination');
        Paginator::defaultSimpleView('front.pagination');
        Blade::directive('money', function (string $expression): string {
            return "<?php echo e(\\App\\Support\\ShopMoney::format($expression)); ?>";
        });

        Order::updated(function (Order $order): void {
            if (! $order->wasChanged('status') || $order->status !== OrderStatus::Shipped) {
                return;
            }

            DB::afterCommit(static function () use ($order): void {
                ShopNotifier::shipped($order);
            });
        });

        // 布局与 home/about/docs 共用同一份品牌，避免各页各自回退到 app.name 后文案不一致。
        View::composer('front.*', function ($view): void {
            $site = SiteSetting::current();

            $data = $view->getData();
            $siteName = $site->brandName((string) config('app.name', 'Jalen'));
            if (SiteKind::is(SiteKind::OFFICIAL) || SiteKind::is(SiteKind::LANDING)) {
                $siteName = OfficialCatalog::displaySiteName($siteName, FrontLocale::normalize(app()->getLocale()));
            }
            if (SiteKind::is(SiteKind::SHOP)) {
                $siteName = ShopCatalog::displaySiteName($siteName, FrontLocale::normalize(app()->getLocale()));
            }

            $announcement = (string) $site->announcement;
            $frontLocale = FrontLocale::normalize(app()->getLocale());
            if (SiteKind::is(SiteKind::FORUM_SHOP)) {
                $siteName = ForumCatalog::siteName($siteName, $frontLocale);
                $announcement = ForumCatalog::announcement($announcement, $frontLocale);
            } elseif (SiteKind::is(SiteKind::SHOP)) {
                $announcement = ShopCatalog::displayAnnouncement($announcement, $frontLocale);
            } elseif (! in_array($frontLocale, ['zh_CN', 'zh_TW'], true) && preg_match('/\p{Han}/u', $announcement)) {
                $announcement = '';
            }

            $view->with([
                'siteName' => $siteName,
                'siteLogo' => $site->brandLogoUrl() ?? FrontBrand::defaultLogoUrl(),
                'announcement' => $announcement,
                'adminPath' => $data['adminPath'] ?? FoundationConfig::panelPath(),
                'cartCount' => AppModules::hasStorefront() ? ShopCart::count() : 0,
            ]);
        });
        FrontPageComposers::register();
        Blade::anonymousComponentPath(resource_path('views/front/mobile/components'), 'm');
    }
}
