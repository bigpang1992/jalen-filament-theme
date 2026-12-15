<?php

namespace Jalen\FilamentTheme\Support;

/**
 * 把包内 CSS/JS 同步到 public/，开箱即用，不依赖手工 vendor:publish。
 */
final class EnsuresPublicAssets
{
    /**
     * @return list<string> 本次实际复制的目标路径
     */
    public static function sync(): array
    {
        $root = dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'resources';
        $map = [
            $root.DIRECTORY_SEPARATOR.'css'.DIRECTORY_SEPARATOR.'jalen-style.css' => public_path('css/filament/jalen-style.css'),
            $root.DIRECTORY_SEPARATOR.'css'.DIRECTORY_SEPARATOR.'jalen-catalog.css' => public_path('css/filament/jalen-catalog.css'),
            $root.DIRECTORY_SEPARATOR.'css'.DIRECTORY_SEPARATOR.'admin-login-jalen.css' => public_path('css/filament/admin-login-jalen.css'),
            $root.DIRECTORY_SEPARATOR.'css'.DIRECTORY_SEPARATOR.'admin-dashboard-jalen.css' => public_path('css/filament/admin-dashboard-jalen.css'),
            $root.DIRECTORY_SEPARATOR.'css'.DIRECTORY_SEPARATOR.'admin-layout-jalen.css' => public_path('css/filament/admin-layout-jalen.css'),
            $root.DIRECTORY_SEPARATOR.'css'.DIRECTORY_SEPARATOR.'filament-docs.css' => public_path('css/filament/filament-docs.css'),
            $root.DIRECTORY_SEPARATOR.'js'.DIRECTORY_SEPARATOR.'jalen-metrics.js' => public_path('js/filament/jalen-metrics.js'),
            $root.DIRECTORY_SEPARATOR.'js'.DIRECTORY_SEPARATOR.'admin-login-screensaver.js' => public_path('js/filament/admin-login-screensaver.js'),
            $root.DIRECTORY_SEPARATOR.'images'.DIRECTORY_SEPARATOR.'jalen-logo.svg' => public_path('images/jalen-logo.svg'),
            $root.DIRECTORY_SEPARATOR.'images'.DIRECTORY_SEPARATOR.'admin-login'.DIRECTORY_SEPARATOR.'login_left.png' => public_path('images/admin-login/login_left.png'),
        ];

        $apex = $root.DIRECTORY_SEPARATOR.'js'.DIRECTORY_SEPARATOR.'apexcharts.min.js';
        if (is_file($apex)) {
            $map[$apex] = public_path('js/filament/apexcharts.min.js');
        }

        $copied = [];

        foreach ($map as $from => $to) {
            if (! is_file($from)) {
                continue;
            }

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

        return $copied;
    }
}
