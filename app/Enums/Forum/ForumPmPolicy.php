<?php

declare(strict_types=1);

namespace App\Enums\Forum;

enum ForumPmPolicy: string
{
    case All = 'all';
    /** 仅接收自己关注的人发来的私信。 */
    case Following = 'following';
    case None = 'none';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $policy): string => $policy->value, self::cases());
    }

    public static function fromStored(?string $value): self
    {
        return self::tryFrom((string) $value) ?? self::All;
    }
}
