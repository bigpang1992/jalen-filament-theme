<?php

declare(strict_types=1);

namespace App\Support\Forum;

use App\Contracts\AiCs\KnowledgeSourceProvider;
use App\Models\Forum\ForumMembershipPlan;
use App\Support\AppModules;
use App\Support\TableExists;

final class ForumKnowledgeProvider implements KnowledgeSourceProvider
{
    /** @return list<array{type: string, id: int, heading: string, body: string}> */
    public function collect(string $locale): array
    {
        if (! AppModules::hasForum()) {
            return [];
        }

        $lines = [
            '发帖、回复、签到可获得论坛积分和经验。',
            '付费帖未购买只能看预览，正文不会提供给客服。',
            '会员套餐可享受对应折扣和阅读权益。',
            '积分抵现：'.(ForumSettings::bool('credit_redeem_enabled') ? '已开启' : '未开启'),
        ];
        if (TableExists::has('forum_membership_plans')) {
            ForumMembershipPlan::query()->where('is_active', true)->orderBy('id')->chunkById(20, function ($rows) use (&$lines): void {
                foreach ($rows as $plan) {
                    $lines[] = '会员套餐 '.$plan->t('name', $plan->name).'，'.$plan->duration_days.' 天';
                }
            });
        }

        return [['type' => 'forum_rule', 'id' => 1, 'heading' => '社区规则', 'body' => implode("\n", $lines)]];
    }
}
