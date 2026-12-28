<?php

namespace App\Support;

use App\Models\SiteRuntime;

final class SiteKind
{
    public const STARTER = 'starter';

    public const OFFICIAL = 'official';

    public const LANDING = 'landing';

    public const SHOP = 'shop';

    public const FORUM_SHOP = 'forum_shop';

    /** @return list<string> */
    public static function implemented(): array
    {
        $kinds = [];

        foreach ((array) config('jalen-site.kinds', []) as $key => $meta) {
            if (! is_string($key) || $key === '') {
                continue;
            }
            if (is_array($meta) && ! empty($meta['reserved'])) {
                continue;
            }
            $kinds[] = $key;
        }

        return $kinds !== [] ? $kinds : [self::STARTER, self::OFFICIAL, self::LANDING];
    }

    public static function current(): string
    {
        return once(function (): string {
            $runtime = self::runtimeKind();
            if ($runtime !== null) {
                return $runtime;
            }

            $kind = (string) config('jalen-site.kind', self::STARTER);

            return in_array($kind, self::implemented(), true) ? $kind : self::STARTER;
        });
    }

    public static function is(string $kind): bool
    {
        return self::current() === $kind;
    }

    /** 官网 / 落地页 / 商城：可交付成品，不暴露 Starter 说明页与后台入口。 */
    public static function isDeliverable(): bool
    {
        return in_array(self::current(), [self::OFFICIAL, self::LANDING, self::SHOP, self::FORUM_SHOP], true);
    }

    /** 该类型是否把商店当作正式商城前台，而不是 starter 演示模块。 */
    public static function hasStorefront(?string $kind = null): bool
    {
        $kind ??= self::current();

        return (bool) config('jalen-site.kinds.'.$kind.'.storefront', false);
    }

    public static function label(?string $kind = null): string
    {
        $kind ??= self::current();
        $label = config('jalen-site.kinds.'.$kind.'.label');

        return is_string($label) && $label !== '' ? $label : $kind;
    }

    /**
     * @return list<string>
     */
    public static function modulesFor(string $kind): array
    {
        $modules = config('jalen-site.kinds.'.$kind.'.modules', []);

        return array_values(array_filter(
            is_array($modules) ? $modules : [],
            fn (mixed $module): bool => is_string($module) && $module !== '',
        ));
    }

    private static function runtimeKind(): ?string
    {
        if (! TableExists::has('jalen_site_runtime')) {
            return null;
        }

        $kind = SiteRuntime::current()->site_kind;
        if (! is_string($kind) || $kind === '') {
            return null;
        }

        return in_array($kind, self::implemented(), true) ? $kind : null;
    }
}
