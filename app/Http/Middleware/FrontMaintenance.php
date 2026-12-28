<?php

namespace App\Http\Middleware;

use App\Support\Mobile\FrontView;
use Closure;
use Illuminate\Http\Request;
use Jalen\FilamentTheme\Foundation\Models\SiteSetting;
use Symfony\Component\HttpFoundation\Response;

/**
 * 后台「站点设置 → 前台维护模式」开启时，访客看到 503；已登录管理员照常浏览以便验收。
 * 与 php artisan down 不同：后台不受影响。
 */
class FrontMaintenance
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $site = SiteSetting::current();

        if (! $site->front_maintenance || auth('admin')->check()) {
            return $next($request);
        }

        return response()->view(FrontView::name('front.maintenance'), [
            'message' => filled($site->maintenance_message)
                ? (string) $site->maintenance_message
                : __('jalen-filament-theme::foundation.site.maintenance_default'),
        ], 503)->header('Retry-After', '600');
    }
}
