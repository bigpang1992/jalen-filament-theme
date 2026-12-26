<?php

namespace Jalen\FilamentTheme\Concerns;

use Filament\Facades\Filament;
use Filament\Panel;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Jalen\FilamentTheme\DcatColors;
use Jalen\FilamentTheme\Foundation\Pages\ComponentLibrary;
use Jalen\FilamentTheme\Foundation\Pages\Dashboard as FoundationDashboard;
use Jalen\FilamentTheme\Foundation\Pages\FilamentDocs;
use Jalen\FilamentTheme\SoftCompactColors;

trait RegistersThemeStyles
{
    /**
     * Soft+Compact 主样式：public/css/filament/jalen-soft-compact.css。
     */
    protected function registerSoftCompactStylesRenderHook(Panel $panel): void
    {
        $this->registerStylesheetHook($panel, 'css/filament/jalen-soft-compact.css', 'data-jalen-style="soft-compact"');
    }

    /**
     * 通知入口与侧栏搜索框同行置于搜索栏右侧；显式使用 Sidebar 触发器以保留收起态与未读角标。
     */
    protected function registerSoftCompactSidebarNotificationsRenderHook(Panel $panel): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::GLOBAL_SEARCH_END,
            function () use ($panel): string {
                if (Filament::getCurrentPanel()?->getId() !== $panel->getId() || ! Filament::auth()->check()) {
                    return '';
                }

                return view('jalen-filament-theme::components.sidebar-notifications')->render();
            },
        );
    }

    /**
     * Soft+Compact 登录页样式（勿挂到已登录后台页）。
     */
    protected function registerSoftCompactLoginStylesRenderHook(Panel $panel): void
    {
        $this->registerStylesheetHook($panel, 'css/filament/admin-login-soft-compact.css', 'data-jalen-style="soft-compact-login"', $this->loginScope($panel));
    }

    /**
     * 主题主样式：放 public/css，经 HEAD_END 注入（避免 Filament app 包资源 404）。
     */
    protected function registerThemeStylesRenderHook(Panel $panel): void
    {
        $this->registerStylesheetHook($panel, 'css/filament/jalen-style.css', 'data-jalen-style="sheet"');
    }

    /**
     * 后台主布局边距 + PasteHtml 编辑器样式。
     */
    protected function registerLayoutStylesRenderHook(Panel $panel): void
    {
        $this->registerStylesheetHook($panel, 'css/filament/admin-layout-jalen.css', 'data-jalen-style="layout"');
    }

    /**
     * 登录页专用样式（勿挂到已登录后台页）。
     */
    protected function registerLoginStylesRenderHook(Panel $panel): void
    {
        $this->registerStylesheetHook($panel, 'css/filament/admin-login-jalen.css', 'data-jalen-style="login"', $this->loginScope($panel));
    }

    /**
     * 仪表盘专用样式（KPI 卡片 / 问候条）。
     */
    protected function registerDashboardStylesRenderHook(Panel $panel): void
    {
        $this->registerStylesheetHook($panel, 'css/filament/admin-dashboard-jalen.css', 'data-jalen-style="dashboard"', FoundationDashboard::class);
    }

    /**
     * 组件库目录页样式（仅 ComponentLibrary）。
     */
    protected function registerCatalogStylesRenderHook(Panel $panel): void
    {
        $this->registerStylesheetHook($panel, 'css/filament/jalen-catalog.css', 'data-jalen-catalog="sheet"', ComponentLibrary::class);
    }

    /**
     * 离线 Filament 文档页样式（仅 FilamentDocs）。
     */
    protected function registerDocsStylesRenderHook(Panel $panel): void
    {
        $this->registerStylesheetHook($panel, 'css/filament/filament-docs.css', 'data-filament-docs="sheet"', FilamentDocs::class);
    }

    /**
     * HEAD_END 注入 public 下的样式表（带 mtime 版本号）；仅本面板生效，$scopes 可限定到具体 Page。
     *
     * @param  string|array<class-string>|null  $scopes
     */
    protected function registerStylesheetHook(Panel $panel, string $relativePath, string $dataAttribute, string|array|null $scopes = null): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            function () use ($panel, $relativePath, $dataAttribute): string {
                if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                    return '';
                }

                if ($this->isLoginRequest($panel) && in_array($relativePath, [
                    'css/filament/admin-layout-jalen.css',
                    'css/filament/jalen-image-upload.css',
                    'css/filament/jalen-image-lightbox.css',
                    'css/filament/jalen-form-pickers.css',
                ], true)) {
                    return '';
                }

                return static::stylesheetTag($relativePath, $dataAttribute);
            },
            scopes: $scopes,
        );
    }

    /** 文件缺失时返回空串，避免 404 噪音。 */
    public static function stylesheetTag(string $relativePath, string $dataAttribute = ''): string
    {
        $absolute = public_path($relativePath);

        if (! is_file($absolute)) {
            return '';
        }

        $href = asset($relativePath).'?v='.filemtime($absolute);

        return '<link rel="stylesheet" href="'.e($href).'"'.($dataAttribute !== '' ? ' '.$dataAttribute : '').'>';
    }

    /**
     * 注入 Dcat 色板 CSS 变量，保证排在主题 stylesheet 之后。
     */
    protected function registerTokenStyleRenderHook(Panel $panel): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            function () use ($panel): string {
                if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                    return '';
                }

                $css = DcatColors::cssCustomProperties($this->dcatTheme);

                return '<style data-jalen-style="tokens" data-dcat-theme="'.e($this->dcatTheme).'">'."\n".$css."\n</style>";
            }
        );
    }

    /**
     * Soft+Compact：注入 --jalen-teal-* 等桥接 token（值来自 RmbColors，默认 CNY_20）。
     */
    protected function registerSoftCompactTokenStyleRenderHook(Panel $panel): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            function () use ($panel): string {
                if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                    return '';
                }

                $css = SoftCompactColors::cssCustomProperties();

                return '<style data-jalen-style="tokens" data-jalen-tokens="soft-compact">'."\n".$css."\n</style>";
            }
        );
    }

    /**
     * JL-FIELD-UPLOAD 卡片样式：SoftCompact / native 不加载 jalen-style，须单独注入。
     */
    protected function registerImageUploadStylesRenderHook(Panel $panel): void
    {
        $this->registerStylesheetHook($panel, 'css/filament/jalen-image-upload.css', 'data-jalen-style="image-upload"');
        $this->registerStylesheetHook($panel, 'css/filament/jalen-image-lightbox.css', 'data-jalen-style="image-lightbox"');
    }

    /**
     * JL-FIELD-ICON + TreeSelect：SoftCompact / native 不加载 jalen-style，须单独注入。
     */
    protected function registerFormPickersStylesRenderHook(Panel $panel): void
    {
        $this->registerStylesheetHook($panel, 'css/filament/jalen-form-pickers.css', 'data-jalen-style="form-pickers"');
    }
}
