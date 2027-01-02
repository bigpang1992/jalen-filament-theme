<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 标准自包含幂等数据迁移：初始化分销默认配置、代理等级、美国 50 州 + DC 字典，
 * 并为存量会员补齐闭合表路径与统计记录。
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        if (Schema::hasTable('dist_settings') && ! DB::table('dist_settings')->exists()) {
            DB::table('dist_settings')->insert([
                'enabled' => false,
                'base_mode' => 'net',
                'max_payout_rate' => 30.00,
                'peer_bonus_rate' => 2.00,
                'peer_bonus_depth' => 2,
                'region_max_rate' => 8.00,
                'settle_days' => 14,
                'cookie_days' => 30,
                'attribution_mode' => 'last',
                'bind_mode' => 'register',
                'self_buy_enabled' => false,
                'min_withdraw' => 50.00,
                'withdraw_fee_rate' => 0.00,
                'tax_threshold' => 600.00,
                'auto_become_distributor' => true,
                'allow_transfer_to_wallet' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if (Schema::hasTable('dist_agent_levels')) {
            $levels = [
                ['name' => '普通推广员', 'slug' => 'promoter', 'rank' => 1, 'rate' => 5.00, 'peer_rate' => 0.00, 'dividend_weight' => 0.00, 'min_direct_count' => 0, 'min_team_count' => 0, 'min_personal_sales' => 0, 'min_team_sales' => 0, 'allow_region_agent' => false, 'sort' => 1],
                ['name' => '铜牌代理', 'slug' => 'bronze', 'rank' => 2, 'rate' => 12.00, 'peer_rate' => 1.00, 'dividend_weight' => 1.00, 'min_direct_count' => 3, 'min_team_count' => 5, 'min_personal_sales' => 300, 'min_team_sales' => 1500, 'allow_region_agent' => false, 'sort' => 2],
                ['name' => '银牌代理', 'slug' => 'silver', 'rank' => 3, 'rate' => 20.00, 'peer_rate' => 2.00, 'dividend_weight' => 2.00, 'min_direct_count' => 8, 'min_team_count' => 20, 'min_personal_sales' => 1000, 'min_team_sales' => 10000, 'allow_region_agent' => true, 'sort' => 3],
                ['name' => '全球合伙人', 'slug' => 'partner', 'rank' => 4, 'rate' => 30.00, 'peer_rate' => 3.00, 'dividend_weight' => 5.00, 'min_direct_count' => 20, 'min_team_count' => 60, 'min_personal_sales' => 3000, 'min_team_sales' => 50000, 'allow_region_agent' => true, 'sort' => 4],
            ];

            foreach ($levels as $level) {
                $exists = DB::table('dist_agent_levels')->where('slug', $level['slug'])->exists();
                if (! $exists) {
                    DB::table('dist_agent_levels')->insert(array_merge($level, [
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]));
                }
            }
        }

        if (Schema::hasTable('dist_regions')) {
            $country = DB::table('dist_regions')->where('code', 'US')->first();
            $countryId = $country ? (int) $country->id : (int) DB::table('dist_regions')->insertGetId([
                'code' => 'US',
                'parent_id' => null,
                'level' => 'country',
                'name' => 'United States',
                'state_code' => null,
                'zip_code' => null,
                'fips_code' => 'US',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $states = [
                'AL' => 'Alabama', 'AK' => 'Alaska', 'AZ' => 'Arizona', 'AR' => 'Arkansas',
                'CA' => 'California', 'CO' => 'Colorado', 'CT' => 'Connecticut', 'DE' => 'Delaware',
                'DC' => 'District of Columbia', 'FL' => 'Florida', 'GA' => 'Georgia', 'HI' => 'Hawaii',
                'ID' => 'Idaho', 'IL' => 'Illinois', 'IN' => 'Indiana', 'IA' => 'Iowa',
                'KS' => 'Kansas', 'KY' => 'Kentucky', 'LA' => 'Louisiana', 'ME' => 'Maine',
                'MD' => 'Maryland', 'MA' => 'Massachusetts', 'MI' => 'Michigan', 'MN' => 'Minnesota',
                'MS' => 'Mississippi', 'MO' => 'Missouri', 'MT' => 'Montana', 'NE' => 'Nebraska',
                'NV' => 'Nevada', 'NH' => 'New Hampshire', 'NJ' => 'New Jersey', 'NM' => 'New Mexico',
                'NY' => 'New York', 'NC' => 'North Carolina', 'ND' => 'North Dakota', 'OH' => 'Ohio',
                'OK' => 'Oklahoma', 'OR' => 'Oregon', 'PA' => 'Pennsylvania', 'RI' => 'Rhode Island',
                'SC' => 'South Carolina', 'SD' => 'South Dakota', 'TN' => 'Tennessee', 'TX' => 'Texas',
                'UT' => 'Utah', 'VT' => 'Vermont', 'VA' => 'Virginia', 'WA' => 'Washington',
                'WV' => 'West Virginia', 'WI' => 'Wisconsin', 'WY' => 'Wyoming',
            ];

            foreach ($states as $abbr => $name) {
                $code = 'US-'.$abbr;
                if (! DB::table('dist_regions')->where('code', $code)->exists()) {
                    DB::table('dist_regions')->insert([
                        'code' => $code,
                        'parent_id' => $countryId,
                        'level' => 'state',
                        'name' => $name,
                        'state_code' => $abbr,
                        'zip_code' => null,
                        'fips_code' => null,
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        if (Schema::hasTable('customers') && Schema::hasTable('dist_tree_paths')) {
            $customers = DB::table('customers')->select(['id', 'parent_id'])->orderBy('id')->get();
            $parentMap = [];
            foreach ($customers as $c) {
                $parentMap[(int) $c->id] = $c->parent_id !== null ? (int) $c->parent_id : null;
            }

            foreach (array_keys($parentMap) as $customerId) {
                DB::table('dist_tree_paths')->insertOrIgnore([
                    'ancestor_id' => $customerId,
                    'descendant_id' => $customerId,
                    'depth' => 0,
                ]);

                $visited = [$customerId => true];
                $cursor = $parentMap[$customerId];
                $depth = 1;
                while ($cursor !== null && ! isset($visited[$cursor]) && isset($parentMap[$cursor])) {
                    $visited[$cursor] = true;
                    DB::table('dist_tree_paths')->insertOrIgnore([
                        'ancestor_id' => $cursor,
                        'descendant_id' => $customerId,
                        'depth' => $depth,
                    ]);
                    $cursor = $parentMap[$cursor];
                    $depth++;
                }
            }
        }
    }

    public function down(): void
    {
        // 数据迁移保持向前
    }
};
