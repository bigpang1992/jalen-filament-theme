<?php

namespace Jalen\FilamentTheme\Foundation\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * 系统概览用的只读健康摘要（不含密钥）。完整检查留给运维状态 / 安全概览。
 */
final class SystemHealth
{
    /**
     * @param  array{
     *     items?: list<array{label: string, value: string}>,
     *     meters?: list<array{label: string, value: int, foot: string, warn?: bool}>
     * }  $server
     * @return array{
     *     kpis: list<array{tone: string, label: string, value: string, meta: string, href: string, icon: string, alert: bool}>,
     *     checks: list<array{label: string, value: string, status: string, alert: bool}>
     * }
     */
    public static function collect(array $server = []): array
    {
        $checks = self::checks();
        $attention = count(array_filter($checks, fn (array $row): bool => $row['alert']));
        $disk = self::diskMeter($server);
        $failed = self::failedJobCount();
        $queue = (string) config('queue.default', 'sync');
        $env = (string) config('app.env', 'production');
        $debug = (bool) config('app.debug');

        return [
            'kpis' => [
                [
                    'tone' => 'brand',
                    'label' => (string) __('jalen-filament-theme::foundation.dash.kpi_env'),
                    'value' => $env,
                    'meta' => $debug
                        ? (string) __('jalen-filament-theme::foundation.dash.kpi_env_debug')
                        : (string) __('jalen-filament-theme::foundation.dash.kpi_env_meta'),
                    'href' => '',
                    'icon' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm0 0c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3 7.5 7.03 7.5 12s2.015 9 4.5 9Zm-9-9h18',
                    'alert' => $debug && app()->environment('production'),
                ],
                [
                    'tone' => 'goods',
                    'label' => (string) __('jalen-filament-theme::foundation.dash.kpi_disk'),
                    'value' => $disk['value'],
                    'meta' => $disk['meta'],
                    'href' => '',
                    'icon' => 'M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375',
                    'alert' => $disk['alert'],
                ],
                [
                    'tone' => $failed > 0 ? 'pending' : 'users',
                    'label' => (string) __('jalen-filament-theme::foundation.dash.kpi_queue'),
                    'value' => $queue,
                    'meta' => $failed > 0
                        ? (string) __('jalen-filament-theme::foundation.dash.kpi_queue_failed', ['count' => $failed])
                        : (string) __('jalen-filament-theme::foundation.dash.kpi_queue_meta'),
                    'href' => '',
                    'icon' => 'M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 0 1 0 3.75H5.625a1.875 1.875 0 0 1 0-3.75Z',
                    'alert' => $failed > 0,
                ],
                [
                    'tone' => $attention > 0 ? 'pending' : 'faqs',
                    'label' => (string) __('jalen-filament-theme::foundation.dash.kpi_health'),
                    'value' => $attention > 0
                        ? (string) __('jalen-filament-theme::foundation.dash.kpi_health_warn', ['count' => $attention])
                        : (string) __('jalen-filament-theme::foundation.dash.kpi_health_ok'),
                    'meta' => (string) __('jalen-filament-theme::foundation.dash.kpi_health_meta'),
                    'href' => '',
                    'icon' => 'M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z',
                    'alert' => $attention > 0,
                ],
            ],
            'checks' => $checks,
        ];
    }

    /**
     * @return list<array{label: string, value: string, status: string, alert: bool}>
     */
    public static function checks(): array
    {
        $debug = (bool) config('app.debug');
        $production = app()->environment('production');
        $storageOk = is_dir(storage_path()) && is_writable(storage_path());
        $linked = is_link(public_path('storage')) || is_dir(public_path('storage'));
        $failed = self::failedJobCount();
        $headers = (bool) config('security.headers.enabled');
        $captchaOff = (bool) config('captcha.disable');
        $queue = (string) config('queue.default', 'sync');

        return [
            self::check(
                (string) __('jalen-filament-theme::foundation.dash.check_debug'),
                $debug
                    ? (string) __('jalen-filament-theme::foundation.security.state_on')
                    : (string) __('jalen-filament-theme::foundation.security.state_off'),
                $debug && $production,
            ),
            self::check(
                (string) __('jalen-filament-theme::foundation.dash.check_storage'),
                $storageOk
                    ? (string) __('jalen-filament-theme::foundation.dash.check_ok')
                    : (string) __('jalen-filament-theme::foundation.dash.check_bad'),
                ! $storageOk,
            ),
            self::check(
                (string) __('jalen-filament-theme::foundation.dash.check_storage_link'),
                $linked
                    ? (string) __('jalen-filament-theme::foundation.dash.check_ok')
                    : (string) __('jalen-filament-theme::foundation.dash.check_missing'),
                ! $linked,
            ),
            self::check(
                (string) __('jalen-filament-theme::foundation.dash.check_queue'),
                $failed > 0
                    ? (string) __('jalen-filament-theme::foundation.dash.kpi_queue_failed', ['count' => $failed])
                    : $queue,
                $failed > 0 || ($production && $queue === 'sync'),
            ),
            self::check(
                (string) __('jalen-filament-theme::foundation.dash.check_headers'),
                $headers
                    ? (string) __('jalen-filament-theme::foundation.security.state_on')
                    : (string) __('jalen-filament-theme::foundation.security.state_off'),
                ! $headers,
            ),
            self::check(
                (string) __('jalen-filament-theme::foundation.dash.check_captcha'),
                $captchaOff
                    ? (string) __('jalen-filament-theme::foundation.security.state_off')
                    : (string) __('jalen-filament-theme::foundation.security.state_on'),
                $captchaOff && $production,
            ),
        ];
    }

    /**
     * @return array{label: string, value: string, status: string, alert: bool}
     */
    private static function check(string $label, string $value, bool $alert): array
    {
        return [
            'label' => $label,
            'value' => $value,
            'status' => $alert
                ? (string) __('jalen-filament-theme::foundation.dash.check_warn')
                : (string) __('jalen-filament-theme::foundation.dash.check_pass'),
            'alert' => $alert,
        ];
    }

    /**
     * @param  array{meters?: list<array{label: string, value: int, foot: string, warn?: bool}>}  $server
     * @return array{value: string, meta: string, alert: bool}
     */
    private static function diskMeter(array $server): array
    {
        foreach ($server['meters'] ?? [] as $meter) {
            if (($meter['label'] ?? '') === __('jalen-filament-theme::foundation.dash.meter_disk')) {
                $percent = (int) ($meter['value'] ?? 0);

                return [
                    'value' => $percent.'%',
                    'meta' => (string) ($meter['foot'] ?? ''),
                    'alert' => ! empty($meter['warn']),
                ];
            }
        }

        return [
            'value' => '—',
            'meta' => (string) __('jalen-filament-theme::foundation.dash.kpi_disk_meta'),
            'alert' => false,
        ];
    }

    private static function failedJobCount(): int
    {
        $table = (string) config('queue.failed.table', 'failed_jobs');

        try {
            return Schema::hasTable($table) ? (int) DB::table($table)->count() : 0;
        } catch (Throwable) {
            return 0;
        }
    }
}
