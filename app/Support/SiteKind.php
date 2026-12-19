<?php

namespace App\Support;

use App\Models\SiteRuntime;
use Illuminate\Support\Facades\Schema;

final class SiteKind
{
    public const STARTER = 'starter';

    public const OFFICIAL = 'official';

    public const LANDING = 'landing';

    public const SHOP = 'shop';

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
        $runtime = self::runtimeKind();
        if ($runtime !== null) {
            return $runtime;
        }

        $kind = (string) config('jalen-site.kind', self::STARTER);

        return in_array($kind, self::implemented(), true) ? $kind : self::STARTER;
    }

    public static function is(string $kind): bool
    {
        return self::current() === $kind;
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
        try {
            if (! Schema::hasTable('jalen_site_runtime')) {
                return null;
            }
        } catch (\Throwable) {
            return null;
        }

        $kind = SiteRuntime::current()->site_kind;
        if (! is_string($kind) || $kind === '') {
            return null;
        }

        return in_array($kind, self::implemented(), true) ? $kind : null;
    }
}
