<?php

declare(strict_types=1);

namespace App\Enums\Forum;

/** 排行榜允许排序的字段白名单，value 即 forum_profiles 列名。 */
enum ForumRankingMetric: string
{
    case Exp = 'exp';
    case Credit = 'credit';
    case Threads = 'thread_count';
    case Replies = 'reply_count';
    case Followers = 'follower_count';

    public static function fromInput(mixed $value): self
    {
        return (is_string($value) ? self::tryFrom($value) : null) ?? self::Exp;
    }
}
