<?php

namespace Jalen\FilamentTheme\Foundation\Support;

use Composer\InstalledVersions;
use Throwable;

/**
 * 系统概览用的只读服务器快照（无密钥、无完整敏感路径）。
 */
final class ServerSnapshot
{
    /**
     * @return array{
     *     items: list<array{label: string, value: string}>,
     *     meters: list<array{label: string, value: int, foot: string, warn?: bool}>
     * }
     */
    public static function collect(): array
    {
        $disk = self::diskStats(storage_path());
        $memory = self::memoryStats();

        $items = [
            [
                'label' => __('jalen-filament-theme::foundation.dash.server.php'),
                'value' => PHP_VERSION,
            ],
            [
                'label' => __('jalen-filament-theme::foundation.dash.server.laravel'),
                'value' => app()->version(),
            ],
            [
                'label' => __('jalen-filament-theme::foundation.dash.server.filament'),
                'value' => self::packageVersion('filament/filament'),
            ],
            [
                'label' => __('jalen-filament-theme::foundation.dash.server.os'),
                'value' => self::osLabel(),
            ],
            [
                'label' => __('jalen-filament-theme::foundation.dash.server.sapi'),
                'value' => PHP_SAPI.((string) ($_SERVER['SERVER_SOFTWARE'] ?? '') !== ''
                    ? ' · '.self::shortSoftware((string) $_SERVER['SERVER_SOFTWARE'])
                    : ''),
            ],
            [
                'label' => __('jalen-filament-theme::foundation.dash.server.database'),
                'value' => self::databaseLabel(),
            ],
            [
                'label' => __('jalen-filament-theme::foundation.dash.server.env'),
                'value' => (string) config('app.env', 'production')
                    .(config('app.debug') ? ' · debug' : ''),
            ],
            [
                'label' => __('jalen-filament-theme::foundation.dash.server.timezone'),
                'value' => (string) config('app.timezone', 'UTC').' · '.now()->format('Y-m-d H:i:s'),
            ],
            [
                'label' => __('jalen-filament-theme::foundation.dash.server.drivers'),
                'value' => implode(' / ', [
                    'cache:'.(string) config('cache.default'),
                    'queue:'.(string) config('queue.default'),
                    'session:'.(string) config('session.driver'),
                ]),
            ],
            [
                'label' => __('jalen-filament-theme::foundation.dash.server.upload'),
                'value' => 'upload_max='.ini_get('upload_max_filesize')
                    .' · post_max='.ini_get('post_max_size'),
            ],
            [
                'label' => __('jalen-filament-theme::foundation.dash.server.memory'),
                'value' => $memory['label'],
            ],
            [
                'label' => __('jalen-filament-theme::foundation.dash.server.disk'),
                'value' => $disk['label'],
            ],
        ];

        $meters = [];

        if ($disk['percent'] !== null) {
            $meters[] = [
                'label' => __('jalen-filament-theme::foundation.dash.meter_disk'),
                'value' => $disk['percent'],
                'foot' => $disk['label'],
                'warn' => $disk['percent'] >= 85,
            ];
        }

        if ($memory['percent'] !== null) {
            $meters[] = [
                'label' => __('jalen-filament-theme::foundation.dash.meter_memory'),
                'value' => $memory['percent'],
                'foot' => $memory['label'],
                'warn' => $memory['percent'] >= 85,
            ];
        }

        return [
            'items' => $items,
            'meters' => $meters,
        ];
    }

    private static function packageVersion(string $package): string
    {
        try {
            if (class_exists(InstalledVersions::class) && InstalledVersions::isInstalled($package)) {
                return (string) (InstalledVersions::getPrettyVersion($package) ?? '—');
            }
        } catch (Throwable) {
            // ignore
        }

        return '—';
    }

    private static function osLabel(): string
    {
        $family = PHP_OS_FAMILY;
        $release = php_uname('r');
        $machine = php_uname('m');

        $parts = array_values(array_filter([
            $family,
            $release !== '' ? $release : null,
            $machine !== '' ? $machine : null,
        ]));

        return $parts === [] ? PHP_OS : implode(' · ', $parts);
    }

    private static function shortSoftware(string $software): string
    {
        $software = trim(preg_replace('/\s+/', ' ', $software) ?? $software);

        return mb_strlen($software) > 48 ? mb_substr($software, 0, 45).'…' : $software;
    }

    private static function databaseLabel(): string
    {
        $connection = (string) config('database.default', 'mysql');
        $driver = (string) config("database.connections.{$connection}.driver", $connection);
        $database = (string) config("database.connections.{$connection}.database", '');

        if ($database !== '' && ! str_contains($database, DIRECTORY_SEPARATOR)) {
            return "{$driver} · {$database}";
        }

        return $driver;
    }

    /**
     * @return array{label: string, percent: int|null}
     */
    private static function diskStats(string $path): array
    {
        try {
            $total = @disk_total_space($path);
            $free = @disk_free_space($path);
        } catch (Throwable) {
            $total = false;
            $free = false;
        }

        if (! is_float($total) && ! is_int($total)) {
            return ['label' => '—', 'percent' => null];
        }

        $total = (float) $total;
        $free = (is_float($free) || is_int($free)) ? (float) $free : 0.0;

        if ($total <= 0) {
            return ['label' => '—', 'percent' => null];
        }

        $used = max(0.0, $total - $free);
        $percent = (int) round(($used / $total) * 100);

        return [
            'label' => self::bytes($used).' / '.self::bytes($total)
                .'（'.__('jalen-filament-theme::foundation.dash.server.free').' '.self::bytes($free).'）',
            'percent' => max(0, min(100, $percent)),
        ];
    }

    /**
     * @return array{label: string, percent: int|null}
     */
    private static function memoryStats(): array
    {
        $used = memory_get_usage(true);
        $peak = memory_get_peak_usage(true);
        $limitRaw = (string) ini_get('memory_limit');
        $limit = self::parseIniBytes($limitRaw);

        if ($limit === null || $limit <= 0) {
            return [
                'label' => self::bytes($used)
                    .'（'.__('jalen-filament-theme::foundation.dash.server.peak').' '.self::bytes($peak)
                    .' · limit='.$limitRaw.'）',
                'percent' => null,
            ];
        }

        $percent = (int) round(($used / $limit) * 100);

        return [
            'label' => self::bytes($used).' / '.self::bytes($limit)
                .'（'.__('jalen-filament-theme::foundation.dash.server.peak').' '.self::bytes($peak).'）',
            'percent' => max(0, min(100, $percent)),
        ];
    }

    private static function parseIniBytes(string $value): ?int
    {
        $value = trim($value);
        if ($value === '' || $value === '-1') {
            return null;
        }

        if (! preg_match('/^(\d+)([KMG]?)$/i', $value, $m)) {
            return is_numeric($value) ? (int) $value : null;
        }

        $n = (int) $m[1];
        $unit = strtoupper($m[2] ?? '');

        return match ($unit) {
            'G' => $n * 1024 * 1024 * 1024,
            'M' => $n * 1024 * 1024,
            'K' => $n * 1024,
            default => $n,
        };
    }

    private static function bytes(float|int $bytes): string
    {
        $bytes = max(0.0, (float) $bytes);
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;

        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        $precision = $i === 0 ? 0 : ($bytes >= 10 ? 1 : 2);

        return number_format($bytes, $precision, '.', '').' '.$units[$i];
    }
}
