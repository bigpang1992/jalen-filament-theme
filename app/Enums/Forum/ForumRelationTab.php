<?php

declare(strict_types=1);

namespace App\Enums\Forum;

enum ForumRelationTab: string
{
    case Following = 'following';
    case Followers = 'followers';
    case Friends = 'friends';
    case Blocked = 'blocked';
    case Feed = 'feed';

    public static function fromInput(mixed $value): self
    {
        return (is_string($value) ? self::tryFrom($value) : null) ?? self::Following;
    }
}
