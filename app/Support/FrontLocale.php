<?php

namespace App\Support;

use App\Models\SiteRuntime as SiteRuntimeModel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;

/**
 * 前台独立 locale（与后台 AdminLocale / jalen_admin_locale 隔离）。
 * 可选语言目录固定；运营开关、默认语言与启用列表读 jalen_site_runtime。
 */
final class FrontLocale
{
    public const DEFAULT = 'zh_CN';

    /** 默认对外语言：不含 ar。官网种子无阿语正文，避免切换器能进但内容空白。 */
    public const DEFAULT_PUBLIC = ['zh_CN', 'zh_TW', 'en', 'es', 'fr', 'de', 'ja'];

    public const SESSION_KEY = 'jalen_front_locale';

    public const COOKIE_KEY = 'jalen_front_locale';

    public const COOKIE_MINUTES = 60 * 24 * 365;

    /** @var array<string, string> code => native label */
    public const OPTIONS = [
        'zh_CN' => '简体中文',
        'zh_TW' => '繁體中文',
        'en' => 'English',
        'es' => 'Español',
        'fr' => 'Français',
        'de' => 'Deutsch',
        'ja' => '日本語',
        'ar' => 'العربية',
    ];

    /** @var array<string, string> code => compact trigger label */
    public const SHORT = [
        'zh_CN' => '简中',
        'zh_TW' => '繁中',
        'en' => 'EN',
        'es' => 'ES',
        'fr' => 'FR',
        'de' => 'DE',
        'ja' => 'JA',
        'ar' => 'AR',
    ];

    /** @var array<string, string> Accept-Language 前缀 => locale */
    private const ACCEPT_MAP = [
        'zh' => 'zh_CN',
        'en' => 'en',
        'es' => 'es',
        'fr' => 'fr',
        'de' => 'de',
        'ja' => 'ja',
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

    public static function i18nEnabled(): bool
    {
        return self::runtimeSettings()['enabled'];
    }

    public static function defaultCode(): string
    {
        return self::runtimeSettings()['default'];
    }

    /** @return list<string> */
    public static function supportedCodes(): array
    {
        return self::runtimeSettings()['locales'];
    }

    /**
     * 前台实际对外提供的语言。关闭多语言时只保留默认语言。
     *
     * @return list<string>
     */
    public static function publicCodes(): array
    {
        if (! self::i18nEnabled()) {
            return [self::defaultCode()];
        }

        return self::supportedCodes();
    }

    public static function isActive(?string $locale): bool
    {
        return is_string($locale) && in_array($locale, self::publicCodes(), true);
    }

    public static function showSwitcher(): bool
    {
        return self::i18nEnabled() && count(self::publicCodes()) > 1;
    }

    /** @return array<string, string> */
    public static function switcherOptions(): array
    {
        $out = [];
        foreach (self::publicCodes() as $code) {
            $out[$code] = self::OPTIONS[$code] ?? $code;
        }

        return $out;
    }

    public static function resolveActive(?string $locale): string
    {
        $normalized = self::normalize($locale);

        return self::isActive($normalized) ? $normalized : self::defaultCode();
    }

    /**
     * @param  list<string>|mixed  $locales
     * @return array{enabled: bool, default: string, locales: list<string>, corrected: bool}
     */
    public static function sanitizeSettings(bool $enabled, mixed $default, mixed $locales): array
    {
        $corrected = false;
        $picked = [];

        if (is_array($locales)) {
            foreach ($locales as $code) {
                if (is_string($code) && self::isSupported($code) && ! in_array($code, $picked, true)) {
                    $picked[] = $code;
                }
            }
        }

        $ordered = [];
        foreach (self::codes() as $code) {
            if (in_array($code, $picked, true)) {
                $ordered[] = $code;
            }
        }

        $default = is_string($default) ? self::catalogNormalize($default) : self::DEFAULT;
        if (! self::isSupported($default)) {
            $default = self::DEFAULT;
            $corrected = true;
        }

        if ($ordered === []) {
            $ordered = [$default];
            $corrected = true;
        }

        if (! in_array($default, $ordered, true)) {
            if ($enabled) {
                $default = $ordered[0];
            } else {
                $ordered[] = $default;
                $sorted = [];
                foreach (self::codes() as $code) {
                    if (in_array($code, $ordered, true)) {
                        $sorted[] = $code;
                    }
                }
                $ordered = $sorted;
            }
            $corrected = true;
        }

        return [
            'enabled' => $enabled,
            'default' => $default,
            'locales' => $ordered,
            'corrected' => $corrected,
        ];
    }

    public static function normalize(?string $locale): string
    {
        if (! is_string($locale) || $locale === '') {
            return self::defaultCode();
        }

        $mapped = self::catalogNormalize($locale);

        return $mapped !== '' ? $mapped : self::defaultCode();
    }

    private static function catalogNormalize(?string $locale): string
    {
        if (! is_string($locale) || $locale === '') {
            return self::DEFAULT;
        }

        $locale = str_replace('-', '_', $locale);
        $lower = strtolower($locale);

        if (in_array($lower, ['zh', 'zh_cn', 'zh_hans', 'zh_sg'], true)) {
            return 'zh_CN';
        }

        if (in_array($lower, ['zh_tw', 'zh_hk', 'zh_mo', 'zh_hant'], true)) {
            return 'zh_TW';
        }

        if (self::isSupported($locale)) {
            return $locale;
        }

        foreach (self::codes() as $code) {
            if (strtolower($code) === $lower) {
                return $code;
            }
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

    /** 仅 cookie / session 中的显式偏好；不含 Accept-Language，避免无前缀页被浏览器语言改写。 */
    public static function storedPreference(?Request $request = null): ?string
    {
        if (! self::i18nEnabled()) {
            return null;
        }

        $request ??= request();

        $cookie = $request->cookie(self::COOKIE_KEY);
        if (self::isActive($cookie)) {
            return (string) $cookie;
        }

        if ($request->hasSession()) {
            $sessionLocale = $request->session()->get(self::SESSION_KEY);
            if (self::isActive($sessionLocale)) {
                return (string) $sessionLocale;
            }
        }

        return null;
    }

    /**
     * 持久化偏好：关闭多语言时只用默认语言；否则 cookie > session > Accept-Language > 默认。
     */
    public static function preferred(?Request $request = null): string
    {
        if (! self::i18nEnabled()) {
            return self::defaultCode();
        }

        $request ??= request();

        $cookie = $request->cookie(self::COOKIE_KEY);
        if (self::isActive($cookie)) {
            return (string) $cookie;
        }

        if ($request->hasSession()) {
            $sessionLocale = $request->session()->get(self::SESSION_KEY);
            if (self::isActive($sessionLocale)) {
                return (string) $sessionLocale;
            }
        }

        $negotiated = self::negotiate($request);

        return $negotiated ?? self::defaultCode();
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

            $mapped = null;
            if (in_array($tag, ['zh-tw', 'zh-hk', 'zh-mo', 'zh-hant'], true) || str_starts_with($tag, 'zh-hant')) {
                $mapped = 'zh_TW';
            } else {
                $short = explode('-', $tag)[0] ?? '';
                if (isset(self::ACCEPT_MAP[$short])) {
                    $mapped = self::ACCEPT_MAP[$short];
                }
            }

            if ($mapped !== null && self::isActive($mapped)) {
                return $mapped;
            }
        }

        return null;
    }

    public static function apply(string $locale): string
    {
        $locale = self::resolveActive($locale);
        app()->setLocale($locale);
        Carbon::setLocale($locale);
        Context::add('locale', $locale);
        URL::defaults(['locale' => $locale]);
        URL::formatPathUsing(static fn (string $path): string => self::withoutDefaultPrefix($path));

        return $locale;
    }

    /**
     * 默认语言对外 URL 不带 locale 前缀；其它语言保持 /{locale}/...。
     */
    public static function withoutDefaultPrefix(string $path): string
    {
        $default = self::defaultCode();
        $normalized = '/'.trim($path, '/');

        if ($normalized === '/'.$default) {
            return '/';
        }

        $prefix = '/'.$default.'/';
        if (str_starts_with($normalized, $prefix)) {
            return '/'.substr($normalized, strlen($prefix));
        }

        return $normalized;
    }

    public static function urlFor(string $locale, string $path = '/', ?string $query = null): string
    {
        $locale = self::resolveActive($locale);
        $normalized = '/'.trim($path, '/');
        if ($normalized === '/') {
            $target = $locale === self::defaultCode() ? '/' : '/'.$locale.'/';
        } else {
            $target = $locale === self::defaultCode() ? $normalized : '/'.$locale.$normalized;
        }

        if (is_string($query) && $query !== '') {
            $target .= '?'.$query;
        }

        return $target;
    }

    /**
     * 首页链接。非默认语言用 /{locale}/，避开浏览器里已缓存的 /{locale} → / 旧 301。
     * Laravel url()/route() 会去掉尾斜杠，所以这里直接拼绝对地址。
     */
    public static function homeUrl(?string $locale = null): string
    {
        $locale = self::resolveActive($locale ?? (string) app()->getLocale());
        $path = self::urlFor($locale, '/');
        $root = rtrim(request()->root(), '/');

        return $path === '/' ? $root : $root.$path;
    }

    /**
     * 默认语言可在后台改掉，对应前缀 301 不能被浏览器永久记住。
     */
    public static function redirectStrippingDefaultPrefix(string $to): RedirectResponse
    {
        return redirect($to, 301)->withHeaders([
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    public static function persist(string $locale, ?Request $request = null): string
    {
        $locale = self::resolveActive($locale);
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
        $locale = self::resolveActive($locale);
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

                if ($name === 'front.home') {
                    return self::homeUrl($locale);
                }

                return route($name, $params);
            }
        }

        return self::homeUrl($locale);
    }

    /**
     * @return array{enabled: bool, default: string, locales: list<string>}
     */
    private static function runtimeSettings(): array
    {
        return once(function (): array {
            $fallbackLocales = self::DEFAULT_PUBLIC;
            $defaults = [
                'enabled' => true,
                'default' => self::DEFAULT,
                'locales' => $fallbackLocales,
            ];

            if (! TableExists::has('jalen_site_runtime')) {
                return $defaults;
            }

            try {
                if (! Schema::hasColumn('jalen_site_runtime', 'front_i18n_enabled')
                    || ! Schema::hasColumn('jalen_site_runtime', 'front_default_locale')
                    || ! Schema::hasColumn('jalen_site_runtime', 'front_locales')) {
                    return $defaults;
                }
            } catch (\Throwable) {
                return $defaults;
            }

            $row = SiteRuntimeModel::current();
            $enabled = $row->front_i18n_enabled;
            $default = $row->front_default_locale;
            $locales = $row->front_locales;

            $sanitized = self::sanitizeSettings(
                $enabled === null ? true : (bool) $enabled,
                is_string($default) && $default !== '' ? $default : self::DEFAULT,
                is_array($locales) && $locales !== [] ? $locales : $fallbackLocales,
            );

            return [
                'enabled' => $sanitized['enabled'],
                'default' => $sanitized['default'],
                'locales' => $sanitized['locales'],
            ];
        });
    }
}
