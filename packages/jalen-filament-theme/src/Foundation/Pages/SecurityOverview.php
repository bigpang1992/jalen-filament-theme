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
     * @return list<array{label: string, value: string, note: string, tone: string, lines: list<string>}>
     */
    public function switchRows(): array
    {
        $sensitive = $this->canSeeSensitiveNetwork();
        $ips = array_values(array_filter(array_map(
            static fn (mixed $ip): string => trim((string) $ip),
            (array) config('security.admin.allowed_ips', []),
        )));
        $debug = (bool) config('app.debug');
        $captchaOff = (bool) config('captcha.disable');
        $force = (bool) config('security.force_initial_password_change', false);
        $headers = (bool) config('security.headers.enabled');
        $hsts = (bool) config('security.headers.hsts');
        $proxies = config('security.trusted_proxies');

        return [
            [
                'label' => __('jalen-filament-theme::foundation.security.label_debug'),
                'value' => $debug
                    ? __('jalen-filament-theme::foundation.security.state_on')
                    : __('jalen-filament-theme::foundation.security.state_off'),
                'note' => $debug
                    ? __('jalen-filament-theme::foundation.security.debug_on')
                    : __('jalen-filament-theme::foundation.security.debug_off'),
                'tone' => $debug ? 'warn' : 'ok',
                'lines' => [],
            ],
            [
                'label' => __('jalen-filament-theme::foundation.security.label_whitelist'),
                'value' => $ips === []
                    ? __('jalen-filament-theme::foundation.security.state_off')
                    : __('jalen-filament-theme::foundation.security.whitelist_on', ['count' => count($ips)]),
                'note' => $ips === []
                    ? __('jalen-filament-theme::foundation.security.whitelist_off')
                    : '',
                'tone' => $ips === [] ? 'muted' : 'ok',
                'lines' => $sensitive ? $ips : [],
            ],
            [
                'label' => __('jalen-filament-theme::foundation.security.label_captcha'),
                'value' => $captchaOff
                    ? __('jalen-filament-theme::foundation.security.state_off')
                    : __('jalen-filament-theme::foundation.security.state_on'),
                'note' => $captchaOff
                    ? __('jalen-filament-theme::foundation.security.captcha_off')
                    : __('jalen-filament-theme::foundation.security.captcha_on'),
                'tone' => $captchaOff ? 'warn' : 'ok',
                'lines' => [],
            ],
            [
                'label' => __('jalen-filament-theme::foundation.security.label_force'),
                'value' => $force
                    ? __('jalen-filament-theme::foundation.security.state_on')
                    : __('jalen-filament-theme::foundation.security.state_off'),
                'note' => $force
                    ? __('jalen-filament-theme::foundation.security.force_on')
                    : __('jalen-filament-theme::foundation.security.force_off'),
                'tone' => $force ? 'ok' : 'muted',
                'lines' => [],
            ],
            [
                'label' => __('jalen-filament-theme::foundation.security.label_headers'),
                'value' => $headers
                    ? __('jalen-filament-theme::foundation.security.state_on')
                    : __('jalen-filament-theme::foundation.security.state_off'),
                'note' => '',
                'tone' => $headers ? 'ok' : 'warn',
                'lines' => [],
            ],
            [
                'label' => __('jalen-filament-theme::foundation.security.label_hsts'),
                'value' => $hsts
                    ? __('jalen-filament-theme::foundation.security.state_on')
                    : __('jalen-filament-theme::foundation.security.state_off'),
                'note' => $hsts ? '' : __('jalen-filament-theme::foundation.security.hsts_off'),
                'tone' => $hsts ? 'ok' : 'muted',
                'lines' => [],
            ],
            [
                'label' => __('jalen-filament-theme::foundation.security.label_proxies'),
                'value' => $sensitive
                    ? $this->proxyLabel($proxies)
                    : ((is_string($proxies) && trim($proxies) !== '')
                        ? __('jalen-filament-theme::foundation.security.proxies_configured')
                        : __('jalen-filament-theme::foundation.security.proxies_empty')),
                'note' => '',
                'tone' => is_string($proxies) && trim($proxies) === '*' ? 'warn' : 'muted',
                'lines' => [],
            ],
        ];
    }

    /**
     * @return list<array{time: string, event: string, detail: string}>
     */
    public function auditEntries(): array
    {
        $entries = [];

        $sensitive = $this->canSeeSensitiveNetwork();
        foreach (SecurityAuditTail::lines() as $line) {
            $entry = $this->parseAuditLine($line);
            if (! $sensitive) {
                $entry['detail'] = $this->redactNetwork($entry['detail']);
            }
            $entries[] = $entry;
        }

        return $entries;
    }

    /**
     * @return array{time: string, event: string, detail: string}
     */
    private function parseAuditLine(string $line): array
    {
        if (! preg_match('/^\[(.*?)\]\s+\S+\.(\w+):\s+(\S+)\s*(.*)$/', $line, $match)) {
            return [
                'time' => '—',
                'event' => __('jalen-filament-theme::foundation.security.audit_raw'),
                'detail' => $line,
            ];
        }

        $detail = trim($match[4]);
        $decoded = $detail !== '' ? json_decode($detail, true) : null;

        if (is_array($decoded)) {
            $parts = [];

            foreach ($decoded as $key => $value) {
                if (is_array($value)) {
                    $value = implode(', ', array_map(static fn (mixed $item): string => (string) $item, $value));
                } elseif (is_bool($value)) {
                    $value = $value ? 'true' : 'false';
                } elseif ($value === null) {
                    $value = 'null';
                }

                if (! $this->canSeeSensitiveNetwork() && self::isNetworkAuditKey((string) $key)) {
                    $value = '[hidden]';
                }

                $parts[] = $key.' '.$value;
            }

            $detail = implode(' · ', $parts);
        }

        return [
            'time' => $match[1],
            'event' => $match[3],
            'detail' => $detail !== '' ? $detail : strtoupper($match[2]),
        ];
    }

    private function canSeeSensitiveNetwork(): bool
    {
        $user = FoundationConfig::authUser();

        return $user instanceof AdminUser && $user->isSuperAdmin();
    }

    private function redactNetwork(string $detail): string
    {
        $detail = preg_replace('/\b(?:\d{1,3}\.){3}\d{1,3}\b/', '[ip]', $detail) ?? $detail;
        $detail = preg_replace('/\b(?:[0-9a-f]{1,4}:){2,7}[0-9a-f]{0,4}\b/i', '[ip]', $detail) ?? $detail;

        return preg_replace('/\b(ip|allowed_ips|remote_addr|client_ip|trusted_proxies)\s+\S+/i', '$1 [hidden]', $detail) ?? $detail;
    }

    private static function isNetworkAuditKey(string $key): bool
    {
        return in_array(strtolower($key), ['ip', 'allowed_ips', 'remote_addr', 'client_ip', 'trusted_proxies', 'ips'], true);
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
