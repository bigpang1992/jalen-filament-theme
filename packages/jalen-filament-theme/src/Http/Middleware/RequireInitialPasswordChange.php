<?php

namespace Jalen\FilamentTheme\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Http\Request;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\Security\InitialPasswordGate;
use Symfony\Component\HttpFoundation\Response;

/**
 * 强制改掉开箱初始口令。仅当 security.force_initial_password_change 为 true 时生效。
 *
 * 放行资料页与登出，其余面板请求跳回资料页。本地演示默认关闭，不打断开箱登录。
 */
class RequireInitialPasswordChange
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! InitialPasswordGate::enforced()) {
            return $next($request);
        }

        $user = Filament::auth()->user();

        if (! $user instanceof AdminUser || ! InitialPasswordGate::pending($user)) {
            return $next($request);
        }

        if ($this->isAllowed($request)) {
            return $next($request);
        }

        $profileUrl = Filament::getProfileUrl();

        if (! is_string($profileUrl) || $profileUrl === '') {
            return $next($request);
        }

        $this->notifyOnce();

        return redirect()->to($profileUrl);
    }

    private function isAllowed(Request $request): bool
    {
        $path = trim($request->path(), '/');

        foreach ([Filament::getProfileUrl(), Filament::getLogoutUrl()] as $url) {
            if (is_string($url) && $this->samePath($path, $url)) {
                return true;
            }
        }

        // 强制改密期间仍允许切换界面语言
        if (preg_match('#/locale/(zh_CN|en)$#', '/'.$path) === 1) {
            return true;
        }

        return false;
    }

    private function samePath(string $requestPath, string $url): bool
    {
        $target = parse_url($url, PHP_URL_PATH);
        $target = trim(is_string($target) ? $target : '', '/');

        return $target !== '' && $requestPath === $target;
    }

    private function notifyOnce(): void
    {
        if (! session()->isStarted() || session()->get(InitialPasswordGate::SESSION_NOTIFIED)) {
            return;
        }

        Notification::make()
            ->title(__('jalen-filament-theme::foundation.security.must_change_title'))
            ->body(__('jalen-filament-theme::foundation.security.must_change_body'))
            ->warning()
            ->persistent()
            ->send();

        session()->put(InitialPasswordGate::SESSION_NOTIFIED, true);
    }
}
