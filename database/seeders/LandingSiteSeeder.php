<?php

namespace Database\Seeders;

use App\Models\Landing\LandingPage;
use App\Support\SiteRuntime;
use Illuminate\Database\Seeder;

class LandingSiteSeeder extends Seeder
{
    public function run(): void
    {
        if (LandingPage::query()->exists()) {
            $this->remapLegacySkins();
            $home = LandingPage::query()->where('is_home', true)->first()
                ?? LandingPage::query()->orderBy('id')->first();
            if ($home) {
                SiteRuntime::setLandingHome((int) $home->id);
            }

            return;
        }

        $pages = [
            [
                'title' => '产品试用落地页',
                'slug' => 'trial',
                'skin' => 'landing-trial',
                'is_home' => true,
                'hero' => [
                    'kicker' => '产品试用',
                    'headline' => '留下需求，我们安排一次演示',
                    'lead' => '填写表单后线索进入后台，销售可标记已处理。',
                    'cta_primary' => '申请试用',
                    'cta_secondary' => '了解方案',
                ],
                'features_title' => '为什么现在试用',
                'features' => [
                    ['title' => '开通快', 'text' => '提交后一个工作日内联系。'],
                    ['title' => '场景清', 'text' => '按你的业务流程演示，而不是念功能清单。'],
                    ['title' => '可退出', 'text' => '试用结束前随时停止，不捆绑年框。'],
                ],
            ],
            [
                'title' => '活动报名落地页',
                'slug' => 'event',
                'skin' => 'landing-event',
                'is_home' => false,
                'hero' => [
                    'kicker' => '线下分享',
                    'headline' => '预留下一场的席位',
                    'lead' => '名额有限，提交报名后我们短信确认。',
                    'cta_primary' => '立即报名',
                    'cta_secondary' => '查看议程',
                ],
                'features_title' => '你将听到',
                'features' => [
                    ['title' => '实践复盘', 'text' => '从选题到上线的真实节奏。'],
                    ['title' => '现场问答', 'text' => '把卡点摊开讲。'],
                    ['title' => '资料包', 'text' => '会后发送讲义与清单。'],
                ],
            ],
            [
                'title' => '到店预约落地页',
                'slug' => 'visit',
                'skin' => 'landing-booking',
                'is_home' => false,
                'hero' => [
                    'kicker' => '到店预约',
                    'headline' => '先留位，到店少排队',
                    'lead' => '告诉我们人数与时段，店员会回电确认。',
                    'cta_primary' => '提交预约',
                    'cta_secondary' => '看地址',
                ],
                'features_title' => '预约须知',
                'features' => [
                    ['title' => '午市', 'text' => '工作日 11:30–13:30。'],
                    ['title' => '晚市', 'text' => '建议提前一天。'],
                    ['title' => '包间', 'text' => '周末请尽早提交。'],
                ],
            ],
        ];

        $homeId = null;
        foreach ($pages as $row) {
            $page = LandingPage::query()->create([
                'title' => $row['title'],
                'slug' => $row['slug'],
                'skin' => $row['skin'],
                'status' => 'published',
                'is_home' => $row['is_home'],
                'published_at' => now(),
                'seo_title' => $row['title'],
                'seo_description' => $row['hero']['lead'],
                'blocks' => [
                    'hero' => $row['hero'],
                    'features_title' => $row['features_title'],
                    'features' => $row['features'],
                    'form' => ['enabled' => true, 'title' => '留下联系方式'],
                    'cta' => ['band' => $row['hero']['headline'], 'button' => $row['hero']['cta_primary']],
                ],
            ]);
            if ($row['is_home']) {
                $homeId = (int) $page->id;
            }
        }

        if ($homeId) {
            SiteRuntime::setLandingHome($homeId);
        }
    }

    private function remapLegacySkins(): void
    {
        $map = [
            'tech-aurora' => 'landing-trial',
            'event-stage' => 'landing-event',
            'restaurant-warm' => 'landing-booking',
        ];

        foreach (LandingPage::query()->get() as $page) {
            $skin = (string) $page->skin;
            if (isset($map[$skin])) {
                $page->update(['skin' => $map[$skin]]);
            }
        }
    }
}
