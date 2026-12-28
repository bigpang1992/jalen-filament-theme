<?php

declare(strict_types=1);

namespace App\Support\Forum;

use App\Models\Forum\ForumBoard;
use Illuminate\Database\Eloquent\Collection;

/** 版块树规模有限，同请求内一次读入后在内存中组装。 */
final class ForumBoards
{
    /** @return Collection<int, ForumBoard> */
    public static function all(): Collection
    {
        return once(fn (): Collection => ForumBoard::query()
            ->orderBy('sort')
            ->orderBy('id')
            ->get()
            ->keyBy('id'));
    }

    public static function find(int $id): ?ForumBoard
    {
        return self::all()->get($id);
    }

    public static function findBySlug(string $slug): ?ForumBoard
    {
        return self::all()->first(fn (ForumBoard $board): bool => $board->slug === $slug);
    }

    /** @return Collection<int, ForumBoard> */
    public static function children(?int $parentId): Collection
    {
        return self::all()
            ->filter(fn (ForumBoard $board): bool => $board->is_visible
                && ($parentId === null ? $board->parent_id === null : (int) $board->parent_id === $parentId))
            ->values();
    }

    /** @return list<ForumBoard> 从根到自身 */
    public static function chain(ForumBoard $board): array
    {
        $chain = [];
        $current = $board;
        while ($current && count($chain) < ForumBoard::MAX_DEPTH) {
            array_unshift($chain, $current);
            $current = $current->parent_id ? self::find((int) $current->parent_id) : null;
        }

        return $chain;
    }

    /** @return list<int> */
    public static function descendantIds(int $id): array
    {
        $ids = [$id];
        foreach (self::children($id) as $child) {
            $ids = [...$ids, ...self::descendantIds((int) $child->id)];
        }

        return $ids;
    }

    public static function isPubliclyListed(ForumBoard $board): bool
    {
        foreach (self::chain($board) as $node) {
            if (! $node->isPublic()) {
                return false;
            }
        }

        return true;
    }

    /** @return list<int> */
    public static function publicIds(): array
    {
        return self::all()
            ->filter(fn (ForumBoard $board): bool => ! $board->isCategory() && self::isPubliclyListed($board))
            ->keys()
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    public static function label(ForumBoard $board): string
    {
        $name = (string) $board->t('name', '');

        return $name !== '' ? $name : (string) $board->name;
    }
}
