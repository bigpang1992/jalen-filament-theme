<?php

declare(strict_types=1);

namespace App\Support\Distribution;

use App\Models\Distribution\DistAgentLevel;
use App\Models\Distribution\DistMemberStat;
use App\Models\Shop\Customer;
use App\Support\TableExists;
use Illuminate\Support\Facades\DB;

/**
 * 代理等级自动晋升判定（与普通会员等级解耦）。
 */
final class AgentLevelService
{
    public static function evaluate(Customer $customer): ?DistAgentLevel
    {
        if (! TableExists::has('dist_agent_levels') || ! TableExists::has('dist_member_stats')) {
            return null;
        }

        if (! $customer->is_distributor) {
            return null;
        }

        $stat = DistMemberStat::query()->find($customer->id);
        $directCount = (int) ($stat->direct_count ?? 0);
        $teamCount = (int) ($stat->team_count ?? 0);
        $personalSales = (float) ($stat->personal_sales ?? 0.0);
        $teamSales = (float) ($stat->team_sales ?? 0.0);

        $current = $customer->dist_agent_level_id
            ? DistAgentLevel::query()->find($customer->dist_agent_level_id)
            : null;
        $currentRank = (int) ($current->rank ?? 0);

        $candidates = DistAgentLevel::query()
            ->where('is_active', true)
            ->where('rank', '>', $currentRank)
            ->orderByDesc('rank')
            ->get();

        foreach ($candidates as $level) {
            if (
                $directCount >= (int) $level->min_direct_count
                && $teamCount >= (int) $level->min_team_count
                && $personalSales >= (float) $level->min_personal_sales
                && $teamSales >= (float) $level->min_team_sales
            ) {
                $customer->forceFill(['dist_agent_level_id' => $level->id])->save();
                DB::afterCommit(static fn () => DistributionNotifier::agentPromoted($customer, $level));

                return $level;
            }
        }

        return null;
    }

    public static function promoteIfAuto(Customer $customer): void
    {
        if (! DistributionSettings::isEnabled() || ! $customer->isMember()) {
            return;
        }

        $settings = DistributionSettings::current();
        if (! $customer->is_distributor && $settings->auto_become_distributor) {
            $baseLevel = DistAgentLevel::query()->where('is_active', true)->orderBy('rank')->first();
            $customer->forceFill([
                'is_distributor' => true,
                'dist_agent_level_id' => $customer->dist_agent_level_id ?? $baseLevel?->id,
            ])->save();
        }

        self::evaluate($customer);
    }
}
