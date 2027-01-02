<?php

declare(strict_types=1);

namespace App\Support\Distribution;

use App\Models\Distribution\DistAgentLevel;
use App\Models\Distribution\DistMemberStat;
use App\Models\Shop\Customer;
use Illuminate\Support\Collection;

/**
 * 前台推广中心辅助：脱敏直推列表与下一代理等级升级进度计算。
 */
final class DistributionProgressService
{
    /**
     * @return array{next_level: ?DistAgentLevel, metrics: list<array{label: string, current: float, target: float, percent: int}>}|null
     */
    public static function nextLevelProgress(Customer $customer): ?array
    {
        $currentRank = 0;
        if ($customer->dist_agent_level_id) {
            $currentRank = (int) (DistAgentLevel::query()->whereKey($customer->dist_agent_level_id)->value('rank') ?? 0);
        }

        $next = DistAgentLevel::query()
            ->where('is_active', true)
            ->where('rank', '>', $currentRank)
            ->orderBy('rank')
            ->first();

        if (! $next) {
            return null;
        }

        $stat = DistMemberStat::query()->find($customer->id);
        $metrics = [
            self::metric((string) __('distribution.front.direct_count'), (float) ($stat->direct_count ?? 0), (float) $next->min_direct_count),
            self::metric((string) __('distribution.front.team_count'), (float) ($stat->team_count ?? 0), (float) $next->min_team_count),
            self::metric((string) __('distribution.front.personal_sales'), (float) ($stat->personal_sales ?? 0), (float) $next->min_personal_sales),
            self::metric((string) __('distribution.front.team_sales'), (float) ($stat->team_sales ?? 0), (float) $next->min_team_sales),
        ];

        return [
            'next_level' => $next,
            'metrics' => $metrics,
        ];
    }

    /**
     * 脱敏返回直推成员列表（隐藏完整手机号/邮箱，防止成员抓取客户隐私）。
     *
     * @return Collection<int, array{name: string, contact: string, joined_at: ?string, is_distributor: bool}>
     */
    public static function maskedDirectReferrals(Customer $customer, int $limit = 20): Collection
    {
        return Customer::query()
            ->where('parent_id', $customer->id)
            ->latest('id')
            ->limit($limit)
            ->get(['id', 'name', 'email', 'phone', 'is_distributor', 'created_at'])
            ->map(static fn (Customer $c): array => [
                'name' => self::maskName((string) $c->name),
                'contact' => self::maskEmail((string) $c->email),
                'joined_at' => $c->created_at?->format('Y-m-d'),
                'is_distributor' => (bool) $c->is_distributor,
            ]);
    }

    /** @return array{label: string, current: float, target: float, percent: int} */
    private static function metric(string $label, float $current, float $target): array
    {
        $percent = $target <= 0 ? 100 : min(100, (int) round(($current / $target) * 100));

        return [
            'label' => $label,
            'current' => round($current, 2),
            'target' => round($target, 2),
            'percent' => $percent,
        ];
    }

    private static function maskName(string $name): string
    {
        $len = mb_strlen($name);
        if ($len <= 1) {
            return $name !== '' ? $name : '*';
        }

        return mb_substr($name, 0, 1).str_repeat('*', min(3, $len - 1));
    }

    private static function maskEmail(string $email): string
    {
        if (! str_contains($email, '@')) {
            return '***';
        }
        [$local, $domain] = explode('@', $email, 2);
        $prefix = mb_substr($local, 0, min(2, mb_strlen($local)));

        return $prefix.'***@'.$domain;
    }
}
