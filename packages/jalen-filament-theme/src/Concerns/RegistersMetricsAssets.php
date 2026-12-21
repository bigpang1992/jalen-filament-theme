<?php

namespace Jalen\FilamentTheme\Concerns;

use Filament\Facades\Filament;
use Filament\Panel;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Jalen\FilamentTheme\Foundation\Pages\ComponentLibrary;

/**
 * 注入 Jalen Metrics（ApexCharts + Alpine 工厂）脚本。
 *
 * 图表库走同源 public/js（CSP script-src 'self'，禁止外链 CDN）。
 * jalen-metrics.js 很小，全局挂载以注册 Alpine 工厂；ApexCharts（~500KB）只在 metricsPages() 列出的页面同步加载，
 * 其它页面若出现图表卡，由 jalen-metrics.js 按需异步加载。
 */
trait RegistersMetricsAssets
{
    /** @var list<class-string> */
    protected array $metricsPages = [ComponentLibrary::class];

    /**
     * 需要首屏即渲染图表的 Page 类（会同步预载 ApexCharts）。
     *
     * @param  list<class-string>  $pages
     */
    public function metricsPages(array $pages, bool $merge = true): static
    {
        $this->metricsPages = array_values(array_unique($merge ? [...$this->metricsPages, ...$pages] : $pages));

        return $this;
    }

    protected function registerMetricsScriptRenderHook(Panel $panel): void
    {
        $apexSrc = static fn (): string => self::versionedAsset('js/filament/apexcharts.min.js');

        if ($this->metricsPages !== []) {
            FilamentView::registerRenderHook(
                PanelsRenderHook::HEAD_END,
                function () use ($panel, $apexSrc): string {
                    if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                        return '';
                    }

                    return '<script src="'.e($apexSrc()).'" data-jalen-apex-lib="1"></script>';
                },
                scopes: $this->metricsPages,
            );
        }

        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            function () use ($panel, $apexSrc): string {
                if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                    return '';
                }

                $loginAction = $panel->getLoginRouteAction();
                if (is_string($loginAction) && request()->route()?->getActionName() === $loginAction) {
                    return '';
                }

                $metricsSrc = self::versionedAsset('js/filament/jalen-metrics.js');

                return '<script src="'.e($metricsSrc).'" data-jalen-style="metrics" data-jalen-apex="'.e($apexSrc()).'"></script>';
            }
        );
    }

    private static function versionedAsset(string $relativePath): string
    {
        $absolute = public_path($relativePath);

        return asset($relativePath).(is_file($absolute) ? '?v='.filemtime($absolute) : '');
    }
}
