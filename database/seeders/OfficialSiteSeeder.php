<?php

namespace Database\Seeders;

use App\Models\Cms\CmsArticle;
use App\Models\Cms\CmsCase;
use App\Models\Cms\CmsChannel;
use App\Models\Cms\CmsLink;
use App\Models\Cms\CmsPage;
use App\Models\Cms\CmsProfile;
use Illuminate\Database\Seeder;
use Jalen\FilamentTheme\Foundation\Models\SiteSetting;

class OfficialSiteSeeder extends Seeder
{
    public function run(): void
    {
        if (CmsPage::query()->exists()) {
            return;
        }

        $site = SiteSetting::query()->first() ?? new SiteSetting();
        if (blank($site->phone)) {
            $site->phone = '400-800-2026';
        }
        if (blank($site->email)) {
            $site->email = 'hello@example.com';
        }
        if (blank($site->contact_note)) {
            $site->contact_note = '工作日 9:00–18:00 回复留言。';
        }
        $site->save();

        CmsProfile::query()->create([
            'address' => '上海市徐汇区示例路 88 号',
            'hours' => '周一至周五 9:00–18:00',
            'wechat' => 'jalen-demo',
            'about_lead' => '我们帮团队把介绍、案例和线索收进同一套可管理的官网。',
        ]);

        $channels = [
            ['title' => '首页', 'slug' => 'home', 'type' => 'home', 'sort' => 1],
            ['title' => '关于', 'slug' => 'about', 'type' => 'page', 'target' => 'about', 'sort' => 2],
            ['title' => '新闻', 'slug' => 'news', 'type' => 'news', 'sort' => 3],
            ['title' => '案例', 'slug' => 'cases', 'type' => 'cases', 'sort' => 4],
            ['title' => '联系', 'slug' => 'contact', 'type' => 'contact', 'sort' => 5],
        ];
        foreach ($channels as $channel) {
            CmsChannel::query()->create($channel + ['is_visible' => true]);
        }

        CmsPage::query()->create([
            'title' => '把业务讲清楚的官网',
            'slug' => 'home',
            'kind' => 'home',
            'excerpt' => '栏目、页面、新闻、案例和留言都可在后台维护，前台按已发布内容展示。',
            'body' => '<p>这是官网演示首页。你可以在后台「内容」里改标题、正文和封面，发布后前台立即可见。</p>',
            'status' => 'published',
            'sort' => 1,
            'published_at' => now(),
            'seo_title' => '官网首页',
            'seo_description' => '可后台维护的企业官网演示。',
        ]);

        CmsPage::query()->create([
            'title' => '关于我们',
            'slug' => 'about',
            'kind' => 'about',
            'excerpt' => '一支把内容管理和前台展示放在同一套底座上的团队。',
            'body' => '<p>我们提供可开关的官网模块：页面支持草稿与发布，新闻和案例可配 SEO，留言进入后台处理。</p>',
            'status' => 'published',
            'sort' => 2,
            'published_at' => now(),
        ]);

        CmsPage::query()->create([
            'title' => '服务说明',
            'slug' => 'services',
            'kind' => 'custom',
            'excerpt' => '从需求沟通到上线维护的合作方式。',
            'body' => '<p>先对齐目标与范围，再按栏目把页面、新闻和案例填进后台。上线后日常改内容不必改代码。</p>',
            'status' => 'published',
            'sort' => 3,
            'published_at' => now(),
        ]);

        foreach ([
            ['春季开放日回顾', 'open-day', '公司动态', '开放日当天演示了内容发布与前台同步。'],
            ['新站点栏目上线', 'channels-live', '产品更新', '导航栏目支持排序与显隐，前台按配置输出。'],
            ['案例库开始接受投稿', 'cases-open', '案例', '欢迎把已交付项目整理进案例栏目。'],
        ] as $i => [$title, $slug, $category, $excerpt]) {
            CmsArticle::query()->create([
                'title' => $title,
                'slug' => $slug,
                'category' => $category,
                'excerpt' => $excerpt,
                'body' => '<p>'.$excerpt.'</p><p>本文为官网演示新闻，可在后台继续编辑或下架。</p>',
                'status' => 'published',
                'sort' => $i + 1,
                'published_at' => now()->subDays(3 - $i),
            ]);
        }

        foreach ([
            ['社区咖啡品牌站', 'cafe-brand', '邻里咖啡', '把门店故事、菜单亮点和到店指引做成可更新的官网。'],
            ['工作室作品集', 'studio-folio', '北岸工作室', '用案例栏目展示项目过程与交付结果。'],
            ['培训机构招生页', 'edu-site', '明径学堂', '课程介绍与报名入口分栏维护，减少静态页反复改稿。'],
        ] as $i => [$title, $slug, $client, $excerpt]) {
            CmsCase::query()->create([
                'title' => $title,
                'slug' => $slug,
                'client' => $client,
                'excerpt' => $excerpt,
                'body' => '<p>'.$excerpt.'</p><p>这是演示案例，封面可在后台上传。</p>',
                'status' => 'published',
                'sort' => $i + 1,
                'published_at' => now(),
            ]);
        }

        CmsLink::query()->create(['title' => '合作伙伴示例', 'url' => 'https://example.com', 'sort' => 1, 'is_visible' => true]);
        CmsLink::query()->create(['title' => '行业资讯示例', 'url' => 'https://example.org', 'sort' => 2, 'is_visible' => true]);
    }
}
