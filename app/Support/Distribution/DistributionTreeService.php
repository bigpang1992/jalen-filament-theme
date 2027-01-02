<?php

declare(strict_types=1);

namespace App\Support\Distribution;

use App\Models\Distribution\DistMemberStat;
use App\Models\Distribution\DistRelationLog;
use App\Models\Distribution\DistTreePath;
use App\Models\Shop\Customer;
use App\Support\TableExists;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * 无限极分销闭合表（Closure Table）维护：节点绑定、防环检测、原子换线、审计日志与统计重算。
 */
final class DistributionTreeService
{
    private const TREE_LOCK_KEY = 'distribution:tree:write';

    public static function ensureNode(int $customerId): void
    {
        if ($customerId <= 0 || ! TableExists::has('dist_tree_paths')) {
            return;
        }

        DB::table('dist_tree_paths')->insertOrIgnore([
            'ancestor_id' => $customerId,
            'descendant_id' => $customerId,
            'depth' => 0,
        ]);
    }

    public static function bind(int $customerId, ?int $parentId, ?int $adminUserId = null, string $reason = '注册绑定'): void
    {
        if ($customerId <= 0 || ! TableExists::has('dist_tree_paths')) {
            return;
        }

        self::withTreeLock(function () use ($customerId, $parentId, $adminUserId, $reason): void {
            DB::transaction(function () use ($customerId, $parentId, $adminUserId, $reason): void {
                self::ensureNode($customerId);
                if ($parentId === null || $parentId <= 0 || $parentId === $customerId) {
                    return;
                }

                $customer = Customer::query()->lockForUpdate()->find($customerId);
                $parent = Customer::query()->find($parentId);
                if (! $customer || ! $parent || $customer->parent_id !== null) {
                    return;
                }

                self::assertNoCycle($customerId, $parentId);
                self::attachSubtreeToParent($customerId, $parentId);
                $customer->forceFill(['parent_id' => $parentId])->save();

                self::logRelation($customerId, null, $parentId, 'bind', 1, $adminUserId, $reason);
                self::refreshAncestorCounts($parentId);
            });
        });
    }

    /**
     * 后台原子换线：把指定会员及其整棵下级子树迁移到新的上级下（支持传 null 脱钩为顶级节点）。
     */
    public static function reassign(
        int $customerId,
        ?int $newParentId,
        ?int $adminUserId = null,
        string $reason = '后台换线',
    ): int {
        $newParentId = ($newParentId !== null && $newParentId > 0) ? $newParentId : null;

        return self::withTreeLock(function () use ($customerId, $newParentId, $adminUserId, $reason): int {
            return DB::transaction(function () use ($customerId, $newParentId, $adminUserId, $reason): int {
                $customer = Customer::query()->lockForUpdate()->findOrFail($customerId);
                $oldParentId = $customer->parent_id !== null ? (int) $customer->parent_id : null;

                if ($oldParentId === $newParentId) {
                    return 0;
                }

                if ($newParentId !== null) {
                    if ($newParentId === $customerId) {
                        throw ValidationException::withMessages(['parent_id' => '上级不能是会员自身']);
                    }
                    if (! Customer::query()->whereKey($newParentId)->exists()) {
                        throw ValidationException::withMessages(['parent_id' => '目标上级不存在']);
                    }
                }

                self::ensureNode($customerId);
                self::assertNoCycle($customerId, $newParentId);

                $oldAncestors = self::ancestorIds($customerId, false);
                $subtreeIds = self::descendantIds($customerId, true);

                // 1) 删除旧祖先集合到当前子树之间的跨界路径
                if ($oldAncestors !== [] && $subtreeIds !== []) {
                    DB::table('dist_tree_paths')
                        ->whereIn('ancestor_id', $oldAncestors)
                        ->whereIn('descendant_id', $subtreeIds)
                        ->delete();
                }

                // 2) 若挂接到新上级，写入新祖先集合 × 子树集合的路径
                if ($newParentId !== null) {
                    self::attachSubtreeToParent($customerId, $newParentId);
                }

                $customer->forceFill(['parent_id' => $newParentId])->save();

                $affectedCount = max(1, count($subtreeIds));
                $action = $newParentId === null ? 'detach' : 'reassign';
                self::logRelation($customerId, $oldParentId, $newParentId, $action, $affectedCount, $adminUserId, $reason);

                $dirtyAncestors = array_values(array_unique(array_merge(
                    $oldAncestors,
                    $newParentId !== null ? self::ancestorIds($newParentId, true) : [],
                )));
                self::recomputeCountsMany($dirtyAncestors);

                return $affectedCount;
            });
        });
    }

    /** @return list<int> 按 depth 升序返回祖先 ID（depth=1 为直推上级） */
    public static function ancestorIds(int $customerId, bool $includeSelf = false): array
    {
        $query = DistTreePath::query()->where('descendant_id', $customerId)->orderBy('depth');
        if (! $includeSelf) {
            $query->where('depth', '>', 0);
        }

        return $query->pluck('ancestor_id')->map(static fn ($id): int => (int) $id)->values()->all();
    }

    /** @return list<int> */
    public static function descendantIds(int $customerId, bool $includeSelf = false): array
    {
        $query = DistTreePath::query()->where('ancestor_id', $customerId)->orderBy('depth');
        if (! $includeSelf) {
            $query->where('depth', '>', 0);
        }

        return $query->pluck('descendant_id')->map(static fn ($id): int => (int) $id)->values()->all();
    }

    public static function assertNoCycle(int $customerId, ?int $newParentId): void
    {
        if ($newParentId === null) {
            return;
        }
        if ($customerId === $newParentId) {
            throw ValidationException::withMessages(['parent_id' => '上级不能是会员自身']);
        }

        $isDescendant = DistTreePath::query()
            ->where('ancestor_id', $customerId)
            ->where('descendant_id', $newParentId)
            ->where('depth', '>', 0)
            ->exists();

        if ($isDescendant) {
            throw ValidationException::withMessages(['parent_id' => '不能将上级调整为自己的下级，会形成循环关系']);
        }
    }

    public static function recomputeCounts(int $customerId): DistMemberStat
    {
        self::recomputeCountsMany([$customerId]);

        return DistMemberStat::query()->firstOrCreate(['customer_id' => $customerId]);
    }

    /**
     * 单次 GROUP BY 聚合批量重算多个祖先节点的直推数与团队人数。
     *
     * @param  list<int>  $customerIds
     */
    public static function recomputeCountsMany(array $customerIds): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $customerIds), static fn (int $id): bool => $id > 0)));
        if ($ids === [] || ! TableExists::has('dist_member_stats')) {
            return;
        }

        $now = now();
        $initRows = array_map(static fn (int $id): array => [
            'customer_id' => $id,
            'direct_count' => 0,
            'team_count' => 0,
            'personal_sales' => 0.00,
            'team_sales' => 0.00,
            'created_at' => $now,
            'updated_at' => $now,
        ], $ids);
        foreach (array_chunk($initRows, 200) as $chunk) {
            DB::table('dist_member_stats')->insertOrIgnore($chunk);
        }

        $directMap = DB::table('dist_tree_paths')
            ->selectRaw('ancestor_id, COUNT(*) as cnt')
            ->whereIn('ancestor_id', $ids)
            ->where('depth', 1)
            ->groupBy('ancestor_id')
            ->pluck('cnt', 'ancestor_id');

        $teamMap = DB::table('dist_tree_paths')
            ->selectRaw('ancestor_id, COUNT(*) as cnt')
            ->whereIn('ancestor_id', $ids)
            ->where('depth', '>', 0)
            ->groupBy('ancestor_id')
            ->pluck('cnt', 'ancestor_id');

        foreach ($ids as $id) {
            DB::table('dist_member_stats')
                ->where('customer_id', $id)
                ->update([
                    'direct_count' => (int) ($directMap[$id] ?? 0),
                    'team_count' => (int) ($teamMap[$id] ?? 0),
                    'updated_at' => $now,
                ]);
        }
    }

    public static function addSales(int $buyerId, float $amount): void
    {
        $amount = round($amount, 2);
        if ($amount === 0.0 || ! TableExists::has('dist_member_stats')) {
            return;
        }

        self::ensureNode($buyerId);
        $ancestors = self::ancestorIds($buyerId, false);
        $allIds = array_values(array_unique([$buyerId, ...$ancestors]));
        $now = now();

        $initRows = array_map(static fn (int $id): array => [
            'customer_id' => $id,
            'direct_count' => 0,
            'team_count' => 0,
            'personal_sales' => 0.00,
            'team_sales' => 0.00,
            'created_at' => $now,
            'updated_at' => $now,
        ], $allIds);
        foreach (array_chunk($initRows, 200) as $chunk) {
            DB::table('dist_member_stats')->insertOrIgnore($chunk);
        }

        $formatted = number_format($amount, 2, '.', '');
        if ($amount > 0) {
            DB::table('dist_member_stats')
                ->where('customer_id', $buyerId)
                ->update([
                    'personal_sales' => DB::raw('personal_sales + '.$formatted),
                    'updated_at' => $now,
                ]);
            if ($ancestors !== []) {
                DB::table('dist_member_stats')
                    ->whereIn('customer_id', $ancestors)
                    ->update([
                        'team_sales' => DB::raw('team_sales + '.$formatted),
                        'updated_at' => $now,
                    ]);
            }

            return;
        }

        $deduct = number_format(abs($amount), 2, '.', '');
        DB::table('dist_member_stats')
            ->where('customer_id', $buyerId)
            ->update([
                'personal_sales' => DB::raw('CASE WHEN personal_sales > '.$deduct.' THEN personal_sales - '.$deduct.' ELSE 0 END'),
                'updated_at' => $now,
            ]);
        if ($ancestors !== []) {
            DB::table('dist_member_stats')
                ->whereIn('customer_id', $ancestors)
                ->update([
                    'team_sales' => DB::raw('CASE WHEN team_sales > '.$deduct.' THEN team_sales - '.$deduct.' ELSE 0 END'),
                    'updated_at' => $now,
                ]);
        }
    }

    private static function attachSubtreeToParent(int $rootId, int $parentId): void
    {
        self::ensureNode($parentId);

        $ancestors = DB::table('dist_tree_paths')
            ->where('descendant_id', $parentId)
            ->get(['ancestor_id', 'depth']);
        $descendants = DB::table('dist_tree_paths')
            ->where('ancestor_id', $rootId)
            ->get(['descendant_id', 'depth']);

        $rows = [];
        foreach ($ancestors as $a) {
            foreach ($descendants as $d) {
                $rows[] = [
                    'ancestor_id' => (int) $a->ancestor_id,
                    'descendant_id' => (int) $d->descendant_id,
                    'depth' => (int) $a->depth + (int) $d->depth + 1,
                ];
            }
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('dist_tree_paths')->insertOrIgnore($chunk);
        }
    }

    private static function refreshAncestorCounts(int $parentId): void
    {
        self::recomputeCountsMany(self::ancestorIds($parentId, true));
    }

    private static function logRelation(
        int $customerId,
        ?int $fromParentId,
        ?int $toParentId,
        string $action,
        int $affectedCount,
        ?int $adminUserId,
        string $reason,
    ): void {
        if (! TableExists::has('dist_relation_logs')) {
            return;
        }

        DistRelationLog::query()->create([
            'customer_id' => $customerId,
            'from_parent_id' => $fromParentId,
            'to_parent_id' => $toParentId,
            'action' => $action,
            'affected_count' => $affectedCount,
            'admin_user_id' => $adminUserId,
            'reason' => mb_substr(trim($reason), 0, 255),
            'ip' => app()->runningInConsole() ? null : request()->ip(),
            'created_at' => now(),
        ]);
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    private static function withTreeLock(callable $callback): mixed
    {
        $lock = Cache::lock(self::TREE_LOCK_KEY, 15);
        if (DB::transactionLevel() > 0) {
            return $callback();
        }

        return $lock->block(5, $callback);
    }
}
