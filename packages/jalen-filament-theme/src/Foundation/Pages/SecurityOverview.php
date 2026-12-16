<?php

namespace Jalen\FilamentTheme\Foundation\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Jalen\FilamentTheme\Foundation\Concerns\TranslatesAdminPageLabels;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\Foundation\Support\SecurityAuditTail;

/**
 * 只读安全概览：限流、白名单、验证码与审计日志尾部。权限沿用 settings.manage。
 */
class SecurityOverview extends Page
{
    use TranslatesAdminPageLabels;

    protected static string $adminLabelKey = 'security_overview';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLockClosed;

    protected static ?string $slug = 'security-overview';

    protected static ?int $navigationSort = 92;

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'jalen-filament-theme::foundation.pages.security-overview';

    public static function canAccess(): bool
    {
        $user = FoundationConfig::authUser();

        return $user instanceof AdminUser && $user->hasPermission('settings.manage');
    }

    /**
     * @return list<array{label: string, value: string}>
     */
    public function limitRows(): array
    {
        $limits = (array) config('security.limits', []);
        $keys = [
            'login' => 'jalen-filament-theme::foundation.security.limit_login',
            'admin_login_ip_per_minute' => 'jalen-filament-theme::foundation.security.limit_admin_login_ip',
            'admin_login_user_per_minute' => 'jalen-filament-theme::foundation.security.limit_admin_login_user',
            'login_per_minute' => 'jalen-filament-theme::foundation.security.limit_login_per_minute',
            'upload_per_minute' => 'jalen-filament-theme::foundation.security.limit_upload',
            'api_read_per_minute' => 'jalen-filament-theme::foundation.security.limit_api_read',
            'captcha_per_minute' => 'jalen-filament-theme::foundation.security.limit_captcha',
        ];

        $rows = [];

        foreach ($keys as $key => $label) {
            $rows[] = [
                'label' => __($label),
                'value' => array_key_exists($key, $limits) ? (string) $limits[$key] : '—',
            ];
        }

        return $rows;
    }

    /**
     * @return list<array{label: string, value: string, lines: list<string>}>
     */
    public function switchRows(): array
    {
        $ips = array_values(array_filter(array_map(
            static fn (mixed $ip): string => trim((string) $ip),
            (array) config('security.admin.allowed_ips', []),
        )));
        $proxies = config('security.trusted_proxies');
        $proxyText = $this->proxyLabel($proxies);

        return [
            [
                'label' => __('jalen-filament-theme::foundation.security.label_debug'),
                'value' => config('app.debug')
                    ? __('jalen-filament-theme::foundation.security.debug_on')
                    : __('jalen-filament-theme::foundation.security.debug_off'),
                'lines' => [],
            ],
            [
                'label' => __('jalen-filament-theme::foundation.security.label_whitelist'),
                'value' => $ips === []
                    ? __('jalen-filament-theme::foundation.security.whitelist_off')
                    : __('jalen-filament-theme::foundation.security.whitelist_on', ['count' => count($ips)]),
                'lines' => $ips,
            ],
            [
                'label' => __('jalen-filament-theme::foundation.security.label_captcha'),
                'value' => config('captcha.disable')
                    ? __('jalen-filament-theme::foundation.security.captcha_off')
                    : __('jalen-filament-theme::foundation.security.captcha_on'),
                'lines' => [],
            ],
            [
                'label' => __('jalen-filament-theme::foundation.security.label_force'),
                'value' => (bool) config('security.force_initial_password_change', false)
                    ? __('jalen-filament-theme::foundation.security.force_on')
                    : __('jalen-filament-theme::foundation.security.force_off'),
                'lines' => [],
            ],
            [
                'label' => __('jalen-filament-theme::foundation.security.label_headers'),
                'value' => config('security.headers.enabled')
                    ? __('jalen-filament-theme::foundation.security.headers_on')
                    : __('jalen-filament-theme::foundation.security.headers_off'),
                'lines' => [],
            ],
            [
                'label' => __('jalen-filament-theme::foundation.security.label_hsts'),
                'value' => config('security.headers.hsts')
                    ? __('jalen-filament-theme::foundation.security.hsts_on')
                    : __('jalen-filament-theme::foundation.security.hsts_off'),
                'lines' => [],
            ],
            [
                'label' => __('jalen-filament-theme::foundation.security.label_proxies'),
                'value' => $proxyText,
                'lines' => [],
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public function auditLines(): array
    {
        return SecurityAuditTail::lines();
    }

    private function proxyLabel(mixed $proxies): string
    {
        if (! is_string($proxies) || trim($proxies) === '') {
            return __('jalen-filament-theme::foundation.security.proxies_empty');
        }

        if (trim($proxies) === '*') {
            return __('jalen-filament-theme::foundation.security.proxies_all');
        }

        return trim($proxies);
    }
}
