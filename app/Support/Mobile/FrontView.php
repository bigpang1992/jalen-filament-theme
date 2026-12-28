<?php

declare(strict_types=1);

namespace App\Support\Mobile;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View as ViewFactory;
use Illuminate\View\View;

/** 前台页面入口：front.x 在手机上对应 front.mobile.x。 */
final class FrontView
{
    public const PREFIX = 'front.';

    public const MOBILE_PREFIX = 'front.mobile.';

    private const PAGE = 'front.mobile.page';

    private const FALLBACK = 'front.mobile.fallback';

    /** @param  array<string, mixed>  $data */
    public static function page(string $view, array $data = []): View
    {
        return view(self::name($view), $data);
    }

    public static function name(string $view): string
    {
        $request = request();
        if (! FrontDevice::isMobile($request)) {
            return $view;
        }

        $mobile = self::mobileName($view);
        if ($mobile === $view) {
            return $view;
        }
        if (ViewFactory::exists($mobile)) {
            $request->attributes->set(self::PAGE, substr($view, strlen(self::PREFIX)));

            return $mobile;
        }

        $request->attributes->set(self::FALLBACK, true);
        if (app()->environment('local', 'testing')) {
            Log::warning('缺少移动端模板，已回退电脑版', ['view' => $view]);
        }

        return $view;
    }

    /** 局部组件：存在移动版时用移动版，否则沿用原版。 */
    public static function partial(string $view): string
    {
        $mobile = self::mobileName($view);

        return $mobile !== $view && ViewFactory::exists($mobile) ? $mobile : $view;
    }

    public static function mobileName(string $view): string
    {
        if (! str_starts_with($view, self::PREFIX) || str_starts_with($view, self::MOBILE_PREFIX)) {
            return $view;
        }

        return self::MOBILE_PREFIX.substr($view, strlen(self::PREFIX));
    }

    public static function currentPage(): string
    {
        return (string) request()->attributes->get(self::PAGE, '');
    }

    public static function isFallback(): bool
    {
        return (bool) request()->attributes->get(self::FALLBACK, false);
    }
}
