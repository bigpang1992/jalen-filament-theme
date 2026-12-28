<?php

declare(strict_types=1);

namespace App\Support\Forum\Social;

use App\Models\Forum\ForumBlock;

final class ForumRelations
{
    /** @return list<int> */
    public static function blockedIds(int $customerId): array
    {
        return once(fn (): array => ForumBlock::query()
            ->where('customer_id', $customerId)
            ->pluck('blocked_id')
            ->map(fn ($id): int => (int) $id)
            ->all());
    }

    public static function hasBlocked(int $customerId, int $otherId): bool
    {
        return ForumBlock::query()->where('customer_id', $customerId)->where('blocked_id', $otherId)->exists();
    }

    public static function isBlockedEitherWay(int $a, int $b): bool
    {
        return ForumBlock::query()
            ->where(fn ($q) => $q->where('customer_id', $a)->where('blocked_id', $b))
            ->orWhere(fn ($q) => $q->where('customer_id', $b)->where('blocked_id', $a))
            ->exists();
    }
}
