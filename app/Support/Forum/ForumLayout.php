<?php

declare(strict_types=1);

namespace App\Support\Forum;

final class ForumLayout
{
    public static function isMallPage(): bool
    {
        $request = request();
        if ($request->routeIs('front.cms.search')) {
            return $request->query('type') === 'products';
        }

        return $request->routeIs('front.forum.shop', 'front.forum.my.*', 'front.shop.*', 'front.cms.*', 'front.about');
    }

    public static function initial(string $name): string
    {
        return mb_strtoupper(mb_substr(trim($name) ?: '?', 0, 1));
    }
}
