<?php

namespace Jalen\FilamentTheme\Concerns;

use Filament\Facades\Filament;
use Filament\Panel;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;

/**
 * 注入 Jalen Metrics（ApexCharts + Alpine 工厂）脚本。
 *
 * 图表库走同源 public/js（CSP script-src 'self'，禁止外链 CDN）。
 */
trait RegistersMetricsAssets
{
    /**
     * 先同步挂 ApexCharts，再挂 Alpine 工厂，避免延后挂载卡片时竞态失败。
     */
    protected function registerMetricsScriptRenderHook(Panel $panel): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            function () use ($panel): string {
                if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                    return '';
                }

                $metricsAbs = public_path('js/filament/jalen-metrics.js');
                $apexAbs = public_path('js/filament/apexcharts.min.js');
                $metricsVer = is_file($metricsAbs) ? (string) filemtime($metricsAbs) : '';
                $apexVer = is_file($apexAbs) ? (string) filemtime($apexAbs) : '';

                $metricsSrc = asset('js/filament/jalen-metrics.js').($metricsVer !== '' ? '?v='.$metricsVer : '');
                $apexSrc = asset('js/filament/apexcharts.min.js').($apexVer !== '' ? '?v='.$apexVer : '');

                return implode('', [
                    '<script src="'.e($apexSrc).'" data-jalen-apex-lib="1"></script>',
                    '<script src="'.e($metricsSrc).'" data-jalen-style="metrics" data-jalen-apex="'.e($apexSrc).'"></script>',
                ]);
            }
        );
    }
}
