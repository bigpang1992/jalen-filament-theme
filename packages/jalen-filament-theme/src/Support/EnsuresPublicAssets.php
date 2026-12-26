<?php

namespace Jalen\FilamentTheme\Support;

/**
 * 把包内 CSS/JS 同步到 public/，开箱即用，不依赖手工 vendor:publish。
 */
final class EnsuresPublicAssets
{
    /** 同进程内已做过 mtime 短路扫描则跳过（artisan serve worker / php-fpm 复用）。 */
    private static bool $syncedThisProcess = false;

    /**
     * 包内 resources 相对路径 => public 相对路径。
     * apexcharts 源文件可以不存在，校验时跳过。
     *
     * @return array<string, string>
     */
    public static function relativeMap(): array
    {
        return [
            'css/jalen-style.css' => 'css/filament/jalen-style.css',
            'css/jalen-image-upload.css' => 'css/filament/jalen-image-upload.css',
            'css/jalen-image-lightbox.css' => 'css/filament/jalen-image-lightbox.css',
            'css/jalen-form-pickers.css' => 'css/filament/jalen-form-pickers.css',
            'css/jalen-soft-compact.css' => 'css/filament/jalen-soft-compact.css',
            'css/jalen-catalog.css' => 'css/filament/jalen-catalog.css',
            'css/admin-login-jalen.css' => 'css/filament/admin-login-jalen.css',
            'css/admin-login-soft-compact.css' => 'css/filament/admin-login-soft-compact.css',
            'css/admin-dashboard-jalen.css' => 'css/filament/admin-dashboard-jalen.css',
            'css/admin-layout-jalen.css' => 'css/filament/admin-layout-jalen.css',
            'css/filament-docs.css' => 'css/filament/filament-docs.css',
            'css/jalen-visual-edit.css' => 'css/filament/jalen-visual-edit.css',
            'js/jalen-metrics.js' => 'js/filament/jalen-metrics.js',
            'js/jalen-visual-edit.js' => 'js/filament/jalen-visual-edit.js',
            'js/admin-login-screensaver.js' => 'js/filament/admin-login-screensaver.js',
            'js/admin-login-particles.js' => 'js/filament/admin-login-particles.js',
            'js/jalen-modal-chrome.js' => 'js/filament/jalen-modal-chrome.js',
            'js/jalen-select-pager.js' => 'js/filament/jalen-select-pager.js',
            'js/jalen-image-lightbox.js' => 'js/filament/jalen-image-lightbox.js',
            'js/apexcharts.min.js' => 'js/filament/apexcharts.min.js',
            'images/jalen-logo.svg' => 'images/jalen-logo.svg',
            'images/jalen-logo.png' => 'images/jalen-logo.png',
            'images/favicon.svg' => 'favicon.svg',
            'images/favicon.ico' => 'favicon.ico',
            'images/favicon-16x16.png' => 'favicon-16x16.png',
            'images/favicon-32x32.png' => 'favicon-32x32.png',
            'images/favicon-48x48.png' => 'favicon-48x48.png',
            'images/favicon-64x64.png' => 'favicon-64x64.png',
            'images/admin-login/login_left.png' => 'images/admin-login/login_left.png',
        ];
    }

    public static function resourcesDirectory(): string
    {
        return dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'resources';
    }

    /**
     * 绝对源路径 => 绝对 public 路径。源文件不存在的项（如可选 apexcharts）不进入映射。
     *
     * @return array<string, string>
     */
    public static function absoluteMap(?string $publicDirectory = null): array
    {
        $publicDirectory ??= public_path();
        $map = [];

        foreach (self::relativeMap() as $relFrom => $relTo) {
            $from = self::join(self::resourcesDirectory(), $relFrom);
            if (! is_file($from)) {
                continue;
            }

            $map[$from] = self::join($publicDirectory, $relTo);
        }

        return $map;
    }

    /** jalen-foundation.auto_sync_assets：null = 非 production 开启。 */
    public static function autoSyncEnabled(): bool
    {
        $configured = config('jalen-foundation.auto_sync_assets');

        if ($configured === null || $configured === '') {
            return ! app()->environment('production');
        }

        return filter_var($configured, FILTER_VALIDATE_BOOL);
    }

    /**
     * @return list<string> 本次实际复制的目标路径
     */
    public static function sync(): array
    {
        if (self::$syncedThisProcess) {
            return [];
        }

        $copied = [];

        foreach (self::absoluteMap() as $from => $to) {
            $dir = dirname($to);
            if (! is_dir($dir) && ! mkdir($dir, 0755, true) && ! is_dir($dir)) {
                continue;
            }

            if (is_file($to) && filemtime($to) >= filemtime($from) && filesize($to) === filesize($from)) {
                continue;
            }

            if (@copy($from, $to)) {
                $copied[] = $to;
            }
        }

        self::$syncedThisProcess = true;

        return $copied;
    }

    /**
     * 对比映射两侧内容（sha256）。缺失或不一致各记一条。
     *
     * @return list<string>
     */
    public static function mismatches(?string $resourcesDirectory = null, ?string $publicDirectory = null): array
    {
        $resourcesDirectory ??= self::resourcesDirectory();
        if ($publicDirectory === null) {
            $publicDirectory = public_path();
        }

        $issues = [];

        foreach (self::relativeMap() as $relFrom => $relTo) {
            $from = self::join($resourcesDirectory, $relFrom);
            $to = self::join($publicDirectory, $relTo);
            $optional = $relFrom === 'js/apexcharts.min.js';

            if (! is_file($from)) {
                if (! $optional) {
                    $issues[] = '缺少源文件：'.$relFrom;
                }

                continue;
            }

            if (! is_file($to)) {
                $issues[] = 'public 缺失：'.$relTo;

                continue;
            }

            if (hash_file('sha256', $from) !== hash_file('sha256', $to)) {
                $issues[] = sprintf(
                    '内容不一致：%s（源 %d 字节 / mtime %d，public %d 字节 / mtime %d）',
                    $relTo,
                    (int) filesize($from),
                    (int) filemtime($from),
                    (int) filesize($to),
                    (int) filemtime($to),
                );
            }
        }

        return $issues;
    }

    private static function join(string $base, string $relative): string
    {
        return rtrim($base, '/\\').DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative);
    }
}
