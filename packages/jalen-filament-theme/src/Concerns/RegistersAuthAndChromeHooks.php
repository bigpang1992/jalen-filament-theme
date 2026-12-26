<?php

namespace Jalen\FilamentTheme\Concerns;

use Filament\Actions\Action;
use Filament\Auth\Pages\Login as FilamentLogin;
use Filament\Facades\Filament;
use Filament\Panel;
use Filament\Support\Facades\FilamentView;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Route;
use Jalen\FilamentTheme\Foundation\Support\AdminLocale;
use Jalen\FilamentTheme\Http\Controllers\SwitchAdminLocaleController;

trait RegistersAuthAndChromeHooks
{
    protected function loginScope(Panel $panel): string
    {
        $loginScope = $panel->getLoginRouteAction();

        return is_string($loginScope) ? $loginScope : FilamentLogin::class;
    }

    protected function isLoginRequest(Panel $panel): bool
    {
        return (string) (request()->route()?->getActionName() ?? '') === $this->loginScope($panel);
    }

    protected function registerLocaleSwitchRoutes(Panel $panel): void
    {
        $panel->routes(function (): void {
            Route::post('/locale/{locale}', SwitchAdminLocaleController::class)
                ->whereIn('locale', AdminLocale::switchableCodes())
                ->name('jalen.locale.switch');
        });
    }

    /**
     * 登录等 simple 页保留右上角紧凑切换（未登录无头像菜单）。
     * 已登录后台语言改走用户菜单，不再占侧栏 footer。
     */
    protected function registerLocaleSwitcherRenderHooks(Panel $panel): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::SIMPLE_PAGE_START,
            function () use ($panel): string {
                if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                    return '';
                }

                return view('jalen-filament-theme::components.locale-switcher', [
                    'variant' => 'auth',
                ])->render();
            },
        );
    }

    protected function registerLocaleUserMenuItems(Panel $panel): void
    {
        $items = [];
        $sort = 50;

        foreach (array_keys(AdminLocale::SWITCHABLE) as $code) {
            $items['locale_'.$code] = Action::make('locale_'.$code)
                ->label(fn (): string => AdminLocale::nativeName($code))
                ->icon(fn (): Heroicon => AdminLocale::resolve() === $code
                    ? Heroicon::CheckCircle
                    : Heroicon::Language)
                ->url(fn (): string => AdminLocale::switchUrl($code))
                ->postToUrl()
                ->disabled(fn (): bool => AdminLocale::resolve() === $code)
                ->sort($sort++);
        }

        $panel->userMenuItems($items);
    }

    /**
     * 登录页动态背景：Windows 屏保式撞边反弹；脚本内自检 .admin-login-jalen。
     */
    protected function registerLoginScreensaverRenderHook(Panel $panel): void
    {
        $loginScope = $this->loginScope($panel);

        FilamentView::registerRenderHook(
            PanelsRenderHook::BODY_END,
            function () use ($panel): string {
                if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                    return '';
                }

                $absolute = public_path('js/filament/admin-login-screensaver.js');
                if (! is_file($absolute)) {
                    return '';
                }

                $src = asset('js/filament/admin-login-screensaver.js').'?v='.filemtime($absolute);

                return '<script src="'.e($src).'" defer data-jalen-style="login-screensaver"></script>';
            },
            scopes: $loginScope,
        );
    }

    /**
     * 仅登录页 simple layout：卡片上方渲染 Jalen 品牌块（勿挂到资料页等其它 simple 页）。
     */
    protected function registerAuthBrandRenderHook(Panel $panel): void
    {
        $loginScope = $this->loginScope($panel);

        FilamentView::registerRenderHook(
            PanelsRenderHook::SIMPLE_LAYOUT_START,
            function () use ($panel): string {
                if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                    return '';
                }

                $brandName = $this->getBrandName();

                if (blank($brandName)) {
                    $panelBrandName = $panel->getBrandName();
                    $brandName = $panelBrandName instanceof Htmlable
                        ? strip_tags($panelBrandName->toHtml())
                        : (string) $panelBrandName;
                }

                return view('jalen-filament-theme::themes.jalen.login-brand', [
                    'brandName' => $brandName,
                    'brandTagline' => $this->getBrandTagline(),
                    'brandLogo' => $panel->getBrandLogo(),
                    'brandLogoHeight' => $panel->getBrandLogoHeight(),
                ])->render();
            },
            scopes: $loginScope,
        );
    }

    /**
     * 登录页左侧粒子点阵（仅登录 scope；脚本自检 .jalen-login-particles）。
     */
    protected function registerLoginParticleRenderHook(Panel $panel): void
    {
        $loginScope = $this->loginScope($panel);

        FilamentView::registerRenderHook(
            PanelsRenderHook::BODY_END,
            function () use ($panel): string {
                if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                    return '';
                }

                $absolute = public_path('js/filament/admin-login-particles.js');
                if (! is_file($absolute)) {
                    return '';
                }

                $src = asset('js/filament/admin-login-particles.js').'?v='.filemtime($absolute);

                return '<script src="'.e($src).'" defer data-jalen-style="login-particles"></script>';
            },
            scopes: $loginScope,
        );
    }

    /**
     * 登录页全屏极光氛围（挂 BODY_START，避免被 layout 的 backdrop-filter 裁成局部）。
     */
    protected function registerLoginAuroraRenderHook(Panel $panel): void
    {
        $loginScope = $this->loginScope($panel);

        FilamentView::registerRenderHook(
            PanelsRenderHook::BODY_START,
            function () use ($panel): string {
                if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                    return '';
                }

                return view('jalen-filament-theme::themes.jalen.login-aurora')->render();
            },
            scopes: $loginScope,
        );
    }

    /**
     * JL-FIELD-UPLOAD：注入缩略图卡 + 大图预览层（CSS 会隐藏 FilePond 原生预览）。
     */
    protected function registerImageLightboxRenderHook(Panel $panel): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::BODY_END,
            function () use ($panel): string {
                if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                    return '';
                }

                if ($this->isLoginRequest($panel)) {
                    return '';
                }

                $html = view('jalen-filament-theme::components.image-lightbox')->render();
                $absolute = public_path('js/filament/jalen-image-lightbox.js');
                if (! is_file($absolute)) {
                    return $html;
                }

                $src = asset('js/filament/jalen-image-lightbox.js').'?v='.filemtime($absolute);

                return $html."\n".'<script src="'.e($src).'" defer data-jalen-style="image-lightbox"></script>';
            }
        );
    }

    /**
     * 后台弹窗拖拽 / 放大缩小脚本（登录页不挂）。
     */
    protected function registerModalChromeRenderHook(Panel $panel): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::BODY_END,
            function () use ($panel): string {
                if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                    return '';
                }

                if ($this->isLoginRequest($panel)) {
                    return '';
                }

                $absolute = public_path('js/filament/jalen-modal-chrome.js');
                if (! is_file($absolute)) {
                    return '';
                }

                $src = asset('js/filament/jalen-modal-chrome.js').'?v='.filemtime($absolute);

                return '<script src="'.e($src).'" defer data-jalen-style="modal-chrome"'
                    .' data-label-fullscreen="'.e(__('jalen-filament-theme::theme.modal_fullscreen')).'"'
                    .' data-label-restore="'.e(__('jalen-filament-theme::theme.modal_restore')).'"'
                    .'></script>';
            }
        );
    }

    /**
     * 可搜索的表单与筛选下拉：选项分页。
     */
    protected function registerSelectPagerRenderHook(Panel $panel): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::BODY_END,
            function () use ($panel): string {
                if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                    return '';
                }

                if ($this->isLoginRequest($panel)) {
                    return '';
                }

                $absolute = public_path('js/filament/jalen-select-pager.js');
                if (! is_file($absolute)) {
                    return '';
                }

                $src = asset('js/filament/jalen-select-pager.js').'?v='.filemtime($absolute);

                return '<script src="'.e($src).'" defer data-jalen-style="select-pager"'
                    .' data-label-prev="'.e(__('jalen-filament-theme::theme.select_prev')).'"'
                    .' data-label-next="'.e(__('jalen-filament-theme::theme.select_next')).'"'
                    .' data-label-page="'.e(__('jalen-filament-theme::theme.select_page')).'"'
                    .'></script>';
            }
        );
    }
}
