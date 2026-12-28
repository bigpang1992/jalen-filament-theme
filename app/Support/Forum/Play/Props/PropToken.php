<?php

declare(strict_types=1);

namespace App\Support\Forum\Play\Props;

use App\Enums\Forum\ForumPropAction;
use App\Support\Forum\ForumAccess;
use Illuminate\Support\Str;

/** 一次性表单令牌：签名绑定会员、动作与道具，随机部分写入 forum_prop_logs.request_token 唯一列。 */
final class PropToken
{
    private const NONCE_LENGTH = 32;

    public static function issue(int $customerId, ForumPropAction $action, int $propId): string
    {
        $nonce = Str::random(self::NONCE_LENGTH);

        return $nonce.'.'.self::sign($customerId, $action, $propId, $nonce);
    }

    public static function verify(string $token, int $customerId, ForumPropAction $action, int $propId): string
    {
        [$nonce, $signature] = array_pad(explode('.', $token, 2), 2, '');
        if (strlen($nonce) !== self::NONCE_LENGTH || ! ctype_alnum($nonce)
            || ! hash_equals(self::sign($customerId, $action, $propId, $nonce), $signature)) {
            ForumAccess::fail('forum_play.error_token');
        }

        return $nonce;
    }

    private static function sign(int $customerId, ForumPropAction $action, int $propId, string $nonce): string
    {
        return hash_hmac('sha256', implode('|', ['forum-prop', $customerId, $action->value, $propId, $nonce]), (string) config('app.key'));
    }
}
