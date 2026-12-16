<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\URL;

/**
 * 前台独立 locale（与后台 AdminLocale / jalen_admin_locale 隔离）。
 */
final class FrontLocale
{
    public const DEFAULT = 'zh_CN';

    public const SESSION_KEY = 'jalen_front_locale';

    public const COOKIE_KEY = 'jalen_front_locale';

    public const COOKIE_MINUTES = 60 * 24 * 365;

    /** @var array<string, string> code => native label */
    public const OPTIONS = [
        'zh_CN' => '简体中文',
        'en' => 'English',
        'es' => 'Español',
        'fr' => 'Français',
        'de' => 'Deutsch',
        'ar' => 'العربية',
    ];

    /** @var array<string, string> code => compact trigger label */
    public const SHORT = [
        'zh_CN' => '中文',
        'en' => 'EN',
        'es' => 'ES',
        'fr' => 'FR',
        'de' => 'DE',
        'ar' => 'AR',
    ];

    /** @var array<string, string> Accept-Language 前缀 => locale */
    private const ACCEPT_MAP = [
        'zh' => 'zh_CN',
        'en' => 'en',
        'es' => 'es',
        'fr' => 'fr',
        'de' => 'de',
        'ar' => 'ar',
    ];

    /** @return list<string> */
    public static function codes(): array
    {
        return array_keys(self::OPTIONS);
    }

    public static function isSupported(?string $locale): bool
    {
        return is_string($locale) && array_key_exists($locale, self::OPTIONS);
    }

    public static function normalize(?string $locale): string
    {
        if (! is_string($locale) || $locale === '') {
            return self::DEFAULT;
        }

        $locale = str_replace('-', '_', $locale);

        if ($locale === 'zh') {
            return 'zh_CN';
        }

        if (self::isSupported($locale)) {
            return $locale;
        }

        $short = strtolower(explode('_', $locale)[0] ?? '');

        return self::ACCEPT_MAP[$short] ?? self::DEFAULT;
    }

    public static function isRtl(?string $locale = null): bool
    {
        return self::normalize($locale ?? app()->getLocale()) === 'ar';
    }

    public static function htmlLang(?string $locale = null): string
    {
        $locale = self::normalize($locale ?? app()->getLocale());

        return str_replace('_', '-', $locale);
    }

    public static function label(string $locale): string
    {
        return self::OPTIONS[self::normalize($locale)] ?? $locale;
    }

    public static function short(string $locale): string
    {
        $locale = self::normalize($locale);

        return self::SHORT[$locale] ?? strtoupper(explode('_', $locale)[0] ?? $locale);
    }

    /**
     * 持久化偏好：cookie > session > Accept-Language > 默认。
     */
    public static function preferred(?Request $request = null): string
    {
        $request ??= request();

        $cookie = $request->cookie(self::COOKIE_KEY);
        if (self::isSupported($cookie)) {
            return (string) $cookie;
        }

        if ($request->hasSession()) {
            $sessionLocale = $request->session()->get(self::SESSION_KEY);
            if (self::isSupported($sessionLocale)) {
                return (string) $sessionLocale;
            }
        }

        $negotiated = self::negotiate($request);

        return $negotiated ?? self::DEFAULT;
    }

    public static function negotiate(Request $request): ?string
    {
        $header = (string) $request->header('Accept-Language', '');
        if ($header === '') {
            return null;
        }

        foreach (explode(',', $header) as $part) {
            $tag = strtolower(trim(explode(';', $part)[0] ?? ''));
            if ($tag === '') {
                continue;
            }

            $short = explode('-', $tag)[0] ?? '';
            if (isset(self::ACCEPT_MAP[$short])) {
                return self::ACCEPT_MAP[$short];
            }
        }

        return null;
    }

    public static function apply(string $locale): string
    {
        $locale = self::normalize($locale);
        app()->setLocale($locale);
        URL::defaults(['locale' => $locale]);

        return $locale;
    }

    public static function persist(string $locale, ?Request $request = null): string
    {
        $locale = self::normalize($locale);
        $request ??= request();

        if ($request->hasSession()) {
            $request->session()->put(self::SESSION_KEY, $locale);
        }

        Cookie::queue(cookie(
            self::COOKIE_KEY,
            $locale,
            self::COOKIE_MINUTES,
            '/',
            null,
            null,
            false,
            false,
            'lax'
        ));

        return self::apply($locale);
    }

    /**
     * 同页切换语言：保留当前前台路由与参数。
     */
    public static function switchUrl(string $locale): string
    {
        $locale = self::normalize($locale);
        $route = request()->route();

        if ($route !== null) {
            $name = $route->getName();
            if (is_string($name) && str_starts_with($name, 'front.')) {
                // 只用 URI 参数；避免 Route::view 的 view/data/status 默认值进查询串
                $params = [];
                foreach ($route->parameterNames() as $key) {
                    $params[$key] = $route->parameter($key);
                }
                $params['locale'] = $locale;

                return route($name, $params);
            }
        }

        return url('/'.$locale);
    }
}
