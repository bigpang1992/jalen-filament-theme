<?php

declare(strict_types=1);

namespace App\Support\Shop;

final class ShopLink
{
    /** 只接受站内绝对路径和 http(s) 地址。 */
    public static function isSafe(string $url): bool
    {
        if ($url === '' || preg_match('/[\x00-\x20\x7F\\\\]/', $url) === 1) {
            return false;
        }
        if (str_starts_with($url, '/')) {
            return ! str_starts_with($url, '//');
        }
        if (preg_match('#^https?://[^/]#i', $url) !== 1) {
            return false;
        }

        $host = parse_url($url, PHP_URL_HOST);

        return is_string($host) && $host !== '' && preg_match('/^[\p{L}\p{N}.\-\[\]:]+$/u', $host) === 1;
    }
}
