<?php

declare(strict_types=1);

namespace App\Support;

use App\Support\Shop\SocialAuthService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Jalen\FilamentTheme\Foundation\Commands\DoctorCommand;

/** 宿主侧上线检查：演示会员口令与海外/双市场生产基线。由 AppServiceProvider 挂到 jalen-foundation.doctor_append。 */
final class FrontDoctorChecks
{
    public static function append(DoctorCommand $doctor, string $level): void
    {
        self::checkDemoCustomerPassword($doctor, $level);
        self::checkOverseasProductionReadiness($doctor, $level);
    }

    private static function checkDemoCustomerPassword(DoctorCommand $doctor, string $level): void
    {
        if (! AppModules::enabled('shop') || ! Schema::hasTable('customers') || ! Schema::hasColumn('customers', 'password')) {
            return;
        }

        $hash = DB::table('customers')->where('email', ShopDemoAccount::EMAIL)->value('password');
        $still = is_string($hash) && $hash !== '' && Hash::check(ShopDemoAccount::PASSWORD, $hash);

        $doctor->report(
            '演示会员口令',
            ! $still,
            '无演示会员默认口令',
            $level,
            ShopDemoAccount::EMAIL.' 仍为开箱口令 '.ShopDemoAccount::PASSWORD,
        );
    }

    private static function checkOverseasProductionReadiness(DoctorCommand $doctor, string $level): void
    {
        $queue = (string) config('queue.default', 'sync');
        $doctor->report(
            '异步队列配置',
            $queue !== 'sync',
            'QUEUE_CONNECTION='.$queue,
            $level === 'error' ? 'warn' : $level,
            '当前为 sync，生产建议切 Redis（Linux 配 Horizon）或 database + queue:work',
        );

        if (MarketRegion::isRealtimeEnabled() && $queue === 'sync') {
            $doctor->report(
                '实时广播与队列',
                false,
                '',
                'warn',
                '已开启实时广播但 QUEUE_CONNECTION=sync，建议切异步队列防止广播超时阻塞业务请求',
            );
        }

        $mailer = (string) config('mail.default', 'log');
        $doctor->report(
            '发信通道配置',
            ! in_array($mailer, ['log', 'array'], true),
            'MAIL_MAILER='.$mailer,
            $level === 'error' ? 'warn' : $level,
            '海外建议配 ses / postmark / resend，大陆建议国内 SMTP + failover',
        );

        $stripeEnabled = (bool) config('shop-payments.channels.stripe.enabled', false);
        if ($stripeEnabled) {
            $secret = trim((string) config('shop-payments.channels.stripe.secret', ''));
            $webhookSecret = trim((string) config('shop-payments.channels.stripe.webhook_secret', ''));
            $ok = $secret !== '' && $webhookSecret !== '';
            $doctor->report(
                'Stripe 密钥与 Webhook',
                $ok,
                'STRIPE_SECRET 与 STRIPE_WEBHOOK_SECRET 已配齐',
                $level,
                '已开启 Stripe 支付但缺少 STRIPE_SECRET 或 STRIPE_WEBHOOK_SECRET',
            );

            if (app()->environment('production')) {
                $isTestKey = str_starts_with($secret, 'sk_test_');
                $doctor->report(
                    'Stripe 生产密钥',
                    ! $isTestKey,
                    '非测试密钥',
                    $level,
                    'production 环境仍在使用 sk_test_ 测试密钥',
                );
                $appUrl = trim((string) config('app.url', ''));
                $doctor->report(
                    'Stripe HTTPS 站点地址',
                    str_starts_with($appUrl, 'https://'),
                    'APP_URL 为 HTTPS',
                    $level,
                    '开启 Stripe 支付时生产 APP_URL 应使用 https://',
                );
            }
        }

        if (SocialAuthService::isEnabled() && app()->environment('production')) {
            $badRedirects = [];
            foreach (SocialAuthService::enabledProviders() as $key => $meta) {
                $redirect = trim((string) config($meta['config_key'].'.redirect', ''));
                if ($redirect !== '' && ! str_starts_with($redirect, 'https://')) {
                    $badRedirects[] = $key;
                }
            }
            $doctor->report(
                'Socialite HTTPS 回调',
                $badRedirects === [],
                '所有已启用 OAuth 回调均为 HTTPS',
                $level,
                '以下渠道回调地址非 HTTPS：'.implode(', ', $badRedirects),
            );
        }
    }
}
