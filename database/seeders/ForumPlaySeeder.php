<?php

namespace Database\Seeders;

use App\Enums\Forum\ForumMedalColor;
use App\Enums\Forum\ForumMedalCondition;
use App\Enums\Forum\ForumMedalIcon;
use App\Enums\Forum\ForumPropEffect;
use App\Models\Forum\ForumMedal;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumProp;
use App\Models\Forum\ForumUserMedal;
use App\Support\Forum\ForumShopDemo;
use App\Support\Forum\Play\Medals\MedalConditions;
use Illuminate\Database\Seeder;

class ForumPlaySeeder extends Seeder
{
    public function run(): void
    {
        if (! ForumMedal::query()->exists()) {
            $this->seedMedals();
        }
        if (! ForumProp::query()->exists()) {
            $this->seedProps();
        }
    }

    private function seedMedals(): void
    {
        $rows = [
            ['初露锋芒', 'Rising Star', '经验达到 100', 'Reach 100 experience', ForumMedalIcon::Star, ForumMedalColor::Bronze, ForumMedalCondition::Exp, 100],
            ['社区达人', 'Community Pro', '经验达到 400', 'Reach 400 experience', ForumMedalIcon::Crown, ForumMedalColor::Gold, ForumMedalCondition::Exp, 400],
            ['开篇作者', 'First Thread', '发表第一个主题', 'Publish your first thread', ForumMedalIcon::Flower, ForumMedalColor::Teal, ForumMedalCondition::Threads, 1],
            ['热心回复', 'Helpful Replier', '累计 20 条回复', 'Post 20 replies', ForumMedalIcon::Heart, ForumMedalColor::Red, ForumMedalCondition::Replies, 20],
            ['坚持一周', 'Week Streak', '连续签到 7 天', 'Check in 7 days in a row', ForumMedalIcon::Sun, ForumMedalColor::Blue, ForumMedalCondition::CheckinStreak, 7],
            ['精华作者', 'Featured Author', '拥有一篇精华主题', 'Have a featured thread', ForumMedalIcon::Diamond, ForumMedalColor::Purple, ForumMedalCondition::Digests, 1],
            ['人气会员', 'Popular Member', '拥有 50 位粉丝', 'Gain 50 followers', ForumMedalIcon::Moon, ForumMedalColor::Silver, ForumMedalCondition::Followers, 50],
            ['社区守护者', 'Community Guardian', '授予维护社区秩序的成员', 'Awarded to members who look after the community', ForumMedalIcon::Shield, ForumMedalColor::Teal, ForumMedalCondition::Manual, 0],
        ];

        $now = now();
        ForumMedal::query()->insert(array_map(fn (array $row, int $i): array => [
            ...$this->copy($row),
            'icon' => $row[4]->value,
            'color' => $row[5]->value,
            'condition' => $row[6]->value,
            'threshold' => $row[7],
            'sort' => $i + 1,
            'created_at' => $now,
            'updated_at' => $now,
        ], $rows, array_keys($rows)));

        $this->grantDemoMedals();
    }

    private function grantDemoMedals(): void
    {
        $medals = ForumMedal::query()->get();
        $members = ForumProfile::query()->whereIn('username', ['linxi', 'muhe', 'qinghe', 'azhe', 'demo_buyer'])->get();
        $now = now();
        $rows = [];

        foreach ($members as $member) {
            $values = MedalConditions::measureAll($member, $medals);
            foreach ($medals as $medal) {
                $earned = $medal->conditionType() === ForumMedalCondition::Manual
                    ? $member->username === 'linxi'
                    : ($values[$medal->condition] ?? 0) >= $medal->threshold;
                if ($earned) {
                    $rows[] = ['medal_id' => $medal->id, 'customer_id' => $member->customer_id, 'created_at' => $now, 'updated_at' => $now];
                }
            }
        }
        if ($rows !== []) {
            ForumUserMedal::query()->insertOrIgnore($rows);
        }
    }

    private function seedProps(): void
    {
        $rows = [
            ['置顶卡', 'Sticky Card', '让自己的主题在版块里置顶 24 小时', 'Pin your thread in its board for 24 hours', ForumPropEffect::Sticky, 100, 24, 100, 1, 50],
            ['高亮卡', 'Highlight Card', '为帖子标题换上醒目颜色，持续 48 小时', 'Color your thread title for 48 hours', ForumPropEffect::Highlight, 30, 48, null, 3, 0],
            ['提升卡', 'Bump Card', '把主题提升到最新回复列表前面', 'Bump your thread to the top of recent activity', ForumPropEffect::Bump, 10, 0, null, 5, 0],
            ['改名卡', 'Rename Card', '修改一次社区用户名', 'Change your community username once', ForumPropEffect::Rename, 200, 0, null, 1, 100],
            ['补签卡', 'Makeup Card', '补上漏签的一天，延续连续签到', 'Fill in one missed check-in day', ForumPropEffect::Checkin, 20, 0, null, 2, 0],
        ];

        $now = now();
        ForumProp::query()->insert(array_map(fn (array $row, int $i): array => [
            ...$this->copy($row),
            'effect' => $row[4]->value,
            'price' => $row[5],
            'duration_hours' => $row[6],
            'stock' => $row[7],
            'daily_limit' => $row[8],
            'min_exp' => $row[9],
            'sort' => $i + 1,
            'created_at' => $now,
            'updated_at' => $now,
        ], $rows, array_keys($rows)));
    }

    /** @return array{name: string, description: string, i18n: string} */
    private function copy(array $row): array
    {
        [$name, $en, $desc, $enDesc] = $row;
        $i18n = ForumShopDemo::i18n(['name' => $name, 'description' => $desc], ['name' => [$en], 'description' => [$enDesc]]);

        return ['name' => $name, 'description' => $desc, 'i18n' => json_encode($i18n, JSON_UNESCAPED_UNICODE)];
    }
}
