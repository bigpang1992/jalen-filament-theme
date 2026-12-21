<?php

namespace App\Support\Templates;

/**
 * 落地页形态模板：试用、活动、课程报名、卖点与表单 CTA。
 */
final class LandingTemplates
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function definitions(): array
    {
        return [
            self::trial(),
            self::event(),
            self::course(),
            self::demo(),
            self::webinar(),
            self::download(),
            self::booking(),
            self::launch(),
        ];
    }

    /** @return array<string, mixed> */
    private static function trial(): array
    {
        return self::row(
            'landing-trial', '试用转化', '产品试用', '产品试用落地页',
            '首屏讲清试用收益，卖点三列，底部表单申请开通。',
            ['落地页', '试用', '表单'], 'hero', 'dark',
            [
                'brand' => '澄观试用', 'visual' => 'aurora', 'nav' => ['收益', '流程', '问答'],
                'hero_image' => 'images/landing/hero-trial.jpg',
                'kicker' => '产品试用 · 表单转化',
                'headline' => '留下需求，开通一次真实试用',
                'lead' => '这一页只做一件事：让访客提交试用申请。卖点、流程和表单标题都为开通服务，不是企业官网栏目。',
                'section_title' => '为什么现在试用',
                'section_lead' => '开通快、场景清、可退出，三条就够做决定。',
                'blocks' => [
                    ['title' => '一个工作日开通', 'text' => '提交后销售按你的场景准备演示环境。'],
                    ['title' => '按流程演示', 'text' => '不念功能清单，对着你的业务走一遍。'],
                    ['title' => '随时可停', 'text' => '试用结束前可退出，不捆绑年框。'],
                ],
                'stats' => [['value' => '14 天', 'label' => '试用期'], ['value' => '1 日', 'label' => '开通'], ['value' => '可退出', 'label' => '无年框']],
                'form_title' => '申请试用', 'form_hint' => '留下姓名与联系方式，我们安排开通。',
                'cta_band' => '现在提交，锁定本周开通名额', 'cta_primary' => '申请试用', 'cta_secondary' => '看流程',
            ],
            self::contentZh('产品试用落地页', 'trial', '产品试用', '留下需求，开通一次真实试用', '提交后线索进入后台，销售可标记已处理。', '申请试用', '看流程', '为什么现在试用', [['一个工作日开通', '提交后销售按你的场景准备演示环境。'], ['按流程演示', '不念功能清单，对着你的业务走一遍。'], ['随时可停', '试用结束前可退出，不捆绑年框。']], '申请试用', '现在提交，锁定本周开通名额'),
            LandingTemplateLocales::trial(),
        );
    }

    /** @return array<string, mixed> */
    private static function event(): array
    {
        return self::row(
            'landing-event', '活动转化', '活动报名', '活动报名落地页',
            '时间地点、议程亮点与报名表单，适合峰会和分享会。',
            ['落地页', '报名', '活动'], 'event', 'violet',
            [
                'brand' => '前沿分享会', 'visual' => 'stage', 'nav' => ['议程', '嘉宾', '报名'],
                'hero_image' => 'images/landing/hero-event.jpg',
                'kicker' => '线下活动 · 名额有限',
                'headline' => '预留下一场分享会的席位',
                'lead' => '把时间地点、你将听到什么、以及报名表单放在同一页。提交后短信确认，不做企业介绍站。',
                'section_title' => '你将听到',
                'blocks' => [
                    ['title' => '实践复盘', 'text' => '从选题到上线的真实节奏。'],
                    ['title' => '现场问答', 'text' => '把卡点摊开讲。'],
                    ['title' => '资料包', 'text' => '会后发送讲义与清单。'],
                ],
                'meta' => '示例：2026 · 城市会场 · 半天',
                'stats' => [['value' => '半天', 'label' => '会期'], ['value' => '80 席', 'label' => '名额'], ['value' => '短信确认', 'label' => '报名']],
                'form_title' => '立即报名', 'form_hint' => '留下姓名与手机，席位确认后短信通知。',
                'cta_band' => '名额有限，先提交报名', 'cta_primary' => '立即报名', 'cta_secondary' => '查看议程',
            ],
            self::contentZh('活动报名落地页', 'event', '线下分享', '预留下一场分享会的席位', '名额有限，提交报名后我们短信确认。', '立即报名', '查看议程', '你将听到', [['实践复盘', '从选题到上线的真实节奏。'], ['现场问答', '把卡点摊开讲。'], ['资料包', '会后发送讲义与清单。']], '立即报名', '名额有限，先提交报名'),
            LandingTemplateLocales::event(),
        );
    }

    /** @return array<string, mixed> */
    private static function course(): array
    {
        return self::row(
            'landing-course', '课程转化', '课程报名', '课程报名落地页',
            '适合谁、学什么、何时开课，表单收集报名意向。',
            ['落地页', '课程', '报名'], 'docs', 'light',
            [
                'brand' => '明径开课', 'visual' => 'cards', 'nav' => ['适合谁', '大纲', '报名'],
                'hero_image' => 'images/landing/hero-course.jpg',
                'kicker' => '课程报名 · 下期开课',
                'headline' => '先看适不适合你，再提交报名意向',
                'lead' => '这一页讲清对象、收获与开课时间，并用表单收集报名。不是学校官网，也不放新闻栏目。',
                'section_title' => '这期课你会带走',
                'blocks' => [
                    ['title' => '最小作品', 'text' => '两周做出可展示的练习成果。'],
                    ['title' => '阶段点评', 'text' => '作业有书面反馈，不只听讲。'],
                    ['title' => '开课信息', 'text' => '时间、名额与退费规则写在表单上方。'],
                ],
                'stats' => [['value' => '12 周', 'label' => '学期'], ['value' => '16 人', 'label' => '小班'], ['value' => '可退费', 'label' => '规则公开']],
                'form_title' => '提交报名意向', 'form_hint' => '留下联系方式，教务会发送开课确认。',
                'cta_band' => '下期名额有限，先登记意向', 'cta_primary' => '提交报名', 'cta_secondary' => '看大纲',
            ],
            self::contentZh('课程报名落地页', '', '课程报名', '先看适不适合你，再提交报名意向', '教务根据表单发送开课确认与材料清单。', '提交报名', '看大纲', '这期课你会带走', [['最小作品', '两周做出可展示的练习成果。'], ['阶段点评', '作业有书面反馈，不只听讲。'], ['开课信息', '时间、名额与退费规则写在表单上方。']], '提交报名意向', '下期名额有限，先登记意向'),
            LandingTemplateLocales::course(),
        );
    }

    /** @return array<string, mixed> */
    private static function demo(): array
    {
        return self::row(
            'landing-demo', '演示转化', '预约演示', '预约演示落地页',
            '面向采购与业务负责人，表单预约一场对口演示。',
            ['落地页', '演示', 'B2B'], 'split', 'light',
            [
                'brand' => '澄观演示', 'visual' => 'saas', 'nav' => ['场景', '准备', '预约'],
                'hero_image' => 'images/landing/hero-demo.jpg',
                'kicker' => '预约演示 · 对口讲解',
                'headline' => '约一场按你流程走的演示',
                'lead' => '留下角色与场景，我们准备对口演示。页面目标是预约，不是公司介绍。',
                'section_title' => '演示前请准备',
                'blocks' => [
                    ['title' => '你的角色', 'text' => '采购、运营或技术，讲解重点不同。'],
                    ['title' => '当前卡点', 'text' => '一两句说清现在怎么做、卡在哪。'],
                    ['title' => '期望结果', 'text' => '演示结束时你希望能判断什么。'],
                ],
                'stats' => [['value' => '45 分', 'label' => '时长'], ['value' => '对口', 'label' => '讲解'], ['value' => '可改期', 'label' => '预约']],
                'form_title' => '预约演示时段', 'form_hint' => '留下公司与角色，我们回复可选时段。',
                'cta_band' => '提交后一个工作日内回复可选时间', 'cta_primary' => '预约演示', 'cta_secondary' => '演示准备',
            ],
            self::contentZh('预约演示落地页', '', '预约演示', '约一场按你流程走的演示', '留下角色与场景，我们准备对口演示。', '预约演示', '演示准备', '演示前请准备', [['你的角色', '采购、运营或技术，讲解重点不同。'], ['当前卡点', '一两句说清现在怎么做、卡在哪。'], ['期望结果', '演示结束时你希望能判断什么。']], '预约演示时段', '提交后一个工作日内回复可选时间'),
            LandingTemplateLocales::demo(),
        );
    }

    /** @return array<string, mixed> */
    private static function webinar(): array
    {
        return self::row(
            'landing-webinar', '讲座转化', '线上讲座', '线上讲座落地页',
            '讲座主题、收获与预约表单，适合获客型直播。',
            ['落地页', '讲座', '预约'], 'hero', 'dark',
            [
                'brand' => '晚间讲座', 'visual' => 'console', 'nav' => ['主题', '收获', '预约'],
                'hero_image' => 'images/landing/hero-webinar.jpg',
                'kicker' => '线上讲座 · 免费预约',
                'headline' => '预约本周四的线上讲解',
                'lead' => '一页说清讲什么、谁适合听、如何进场。提交表单后发送会议链接。',
                'section_title' => '听完可以带走',
                'blocks' => [
                    ['title' => '一张检查清单', 'text' => '会后可直接对照自己的流程。'],
                    ['title' => '三个常见坑', 'text' => '用真实节奏讲，而不是概念堆砌。'],
                    ['title' => '问答入口', 'text' => '直播中收集问题，会后书面补充。'],
                ],
                'meta' => '示例：周四 20:00 · 线上 · 50 分钟',
                'stats' => [['value' => '50 分', 'label' => '时长'], ['value' => '免费', 'label' => '预约'], ['value' => '回放', 'label' => '会后']],
                'form_title' => '预约讲座席位', 'form_hint' => '留下邮箱，开场前发送会议链接。',
                'cta_band' => '席位不限但需预约，先留下邮箱', 'cta_primary' => '预约讲座', 'cta_secondary' => '看收获',
            ],
            self::contentZh('线上讲座落地页', '', '线上讲座', '预约本周四的线上讲解', '提交后发送会议链接，会后可看回放。', '预约讲座', '看收获', '听完可以带走', [['一张检查清单', '会后可直接对照自己的流程。'], ['三个常见坑', '用真实节奏讲，而不是概念堆砌。'], ['问答入口', '直播中收集问题，会后书面补充。']], '预约讲座席位', '席位不限但需预约，先留下邮箱'),
            LandingTemplateLocales::webinar(),
        );
    }

    /** @return array<string, mixed> */
    private static function download(): array
    {
        return self::row(
            'landing-download', '资料转化', '资料领取', '资料领取落地页',
            '用一份清单或白皮书换取联系方式。',
            ['落地页', '资料', '表单'], 'hero', 'light',
            [
                'brand' => '澄观资料', 'visual' => 'cards', 'nav' => ['内容', '适合谁', '领取'],
                'hero_image' => 'images/landing/hero-download.jpg',
                'kicker' => '资料领取 · 表单换取',
                'headline' => '留下邮箱，领取实施检查清单',
                'lead' => '这一页只为领取资料。说明清单里有什么、谁适合用，然后提交表单。',
                'section_title' => '清单里有什么',
                'blocks' => [
                    ['title' => '上线前检查', 'text' => '账号、权限、备份与回滚项。'],
                    ['title' => '角色分工', 'text' => '业务、实施与支持各自要确认的点。'],
                    ['title' => '一周节奏', 'text' => '从开通到第一次复盘的日程表示意。'],
                ],
                'stats' => [['value' => '12 页', 'label' => '清单'], ['value' => 'PDF', 'label' => '格式'], ['value' => '即时', 'label' => '发送']],
                'form_title' => '领取检查清单', 'form_hint' => '提交后把下载说明发到你的邮箱。',
                'cta_band' => '填写邮箱即可领取，无需先注册账号', 'cta_primary' => '领取资料', 'cta_secondary' => '看目录',
            ],
            self::contentZh('资料领取落地页', '', '资料领取', '留下邮箱，领取实施检查清单', '提交后把下载说明发到你的邮箱。', '领取资料', '看目录', '清单里有什么', [['上线前检查', '账号、权限、备份与回滚项。'], ['角色分工', '业务、实施与支持各自要确认的点。'], ['一周节奏', '从开通到第一次复盘的日程表示意。']], '领取检查清单', '填写邮箱即可领取，无需先注册账号'),
            LandingTemplateLocales::download(),
        );
    }

    /** @return array<string, mixed> */
    private static function booking(): array
    {
        return self::row(
            'landing-booking', '预约转化', '到店预约', '到店预约落地页',
            '人数、时段与须知，表单提交后店员回电确认。',
            ['落地页', '预约', '到店'], 'services', 'warm',
            [
                'brand' => '邻里小馆', 'visual' => 'menu', 'nav' => ['时段', '须知', '预约'],
                'hero_image' => 'images/landing/hero-booking.jpg',
                'kicker' => '到店预约 · 先留位',
                'headline' => '先留位，到店少排队',
                'lead' => '告诉我们人数与时段。这一页只做到店预约，不是餐厅品牌官网。',
                'section_title' => '预约须知',
                'blocks' => [
                    ['title' => '午市', 'text' => '工作日 11:30–13:30，适合简餐。'],
                    ['title' => '晚市', 'text' => '建议提前一天提交。'],
                    ['title' => '包间', 'text' => '周末请尽早留位。'],
                ],
                'stats' => [['value' => '回电', 'label' => '确认'], ['value' => '当日', 'label' => '可约午市'], ['value' => '提前', 'label' => '周末包间']],
                'form_title' => '提交到店预约', 'form_hint' => '留下人数、时段与电话，店员会回电确认。',
                'cta_band' => '先提交预约，确认后再出门', 'cta_primary' => '提交预约', 'cta_secondary' => '看须知',
            ],
            self::contentZh('到店预约落地页', 'visit', '到店预约', '先留位，到店少排队', '告诉我们人数与时段，店员会回电确认。', '提交预约', '看须知', '预约须知', [['午市', '工作日 11:30–13:30，适合简餐。'], ['晚市', '建议提前一天提交。'], ['包间', '周末请尽早留位。']], '提交到店预约', '先提交预约，确认后再出门'),
            LandingTemplateLocales::booking(),
        );
    }

    /** @return array<string, mixed> */
    private static function launch(): array
    {
        return self::row(
            'landing-launch', '发布转化', '新品发布', '新品发布落地页',
            '卖点、发售节奏与预约表单，适合新品或活动档期。',
            ['落地页', '发布', '预约'], 'hero', 'dark',
            [
                'brand' => 'NovaPulse', 'visual' => 'aurora', 'nav' => ['卖点', '档期', '预约'],
                'hero_image' => 'images/landing/hero-launch.jpg',
                'kicker' => '新品发布 · 预约提醒',
                'headline' => '预约发售提醒，不错过首发窗口',
                'lead' => '首屏讲清新品差异与发售时间，表单收集提醒。不是品牌官网，也不放新闻栏目。',
                'section_title' => '这次新品差在哪',
                'blocks' => [
                    ['title' => '更短路径', 'text' => '从开箱到跑通第一个任务的步骤更少。'],
                    ['title' => '可对比指标', 'text' => '把延迟与功耗放在同一张说明里。'],
                    ['title' => '首发权益', 'text' => '预约用户优先获得发售通知。'],
                ],
                'meta' => '示例发售：2026 春季窗口',
                'stats' => [['value' => '首发', 'label' => '提醒'], ['value' => '预约', 'label' => '优先'], ['value' => '可退订', 'label' => '通知']],
                'form_title' => '预约发售提醒', 'form_hint' => '留下邮箱，发售窗口开启时通知你。',
                'cta_band' => '先预约提醒，发售当天不用刷新页面', 'cta_primary' => '预约提醒', 'cta_secondary' => '看卖点',
            ],
            self::contentZh('新品发布落地页', '', '新品发布', '预约发售提醒，不错过首发窗口', '留下邮箱，发售窗口开启时通知你。', '预约提醒', '看卖点', '这次新品差在哪', [['更短路径', '从开箱到跑通第一个任务的步骤更少。'], ['可对比指标', '把延迟与功耗放在同一张说明里。'], ['首发权益', '预约用户优先获得发售通知。']], '预约发售提醒', '先预约提醒，发售当天不用刷新页面'),
            LandingTemplateLocales::launch(),
        );
    }

    /**
     * @param  list<string>  $tags
     * @param  array<string, mixed>  $preview
     * @param  array<string, mixed>  $content
     * @param  array<string, array<string, mixed>>  $locales
     * @return array<string, mixed>
     */
    private static function row(
        string $slug,
        string $industry,
        string $style,
        string $title,
        string $summary,
        array $tags,
        string $layout,
        string $tone,
        array $preview,
        array $content,
        array $locales,
    ): array {
        return [
            'slug' => $slug,
            'kinds' => ['landing'],
            'industry' => $industry,
            'style' => $style,
            'title' => $title,
            'summary' => $summary,
            'tags' => $tags,
            'layout' => $layout,
            'tone' => $tone,
            'preview' => $preview,
            'content' => $content,
            'locales' => $locales,
        ];
    }

    /**
     * @param  list<array{0: string, 1: string}>  $features
     * @return array<string, mixed>
     */
    private static function contentZh(
        string $title,
        string $landingSlug,
        string $kicker,
        string $headline,
        string $lead,
        string $ctaPrimary,
        string $ctaSecondary,
        string $featuresTitle,
        array $features,
        string $formTitle,
        string $ctaBand,
    ): array {
        $items = [];
        foreach ($features as [$t, $x]) {
            $items[] = ['title' => $t, 'text' => $x];
        }

        return [
            'landing_slug' => $landingSlug,
            'title' => $title,
            'hero' => [
                'kicker' => $kicker,
                'headline' => $headline,
                'lead' => $lead,
                'cta_primary' => $ctaPrimary,
                'cta_secondary' => $ctaSecondary,
            ],
            'features_title' => $featuresTitle,
            'features' => $items,
            'form_title' => $formTitle,
            'cta_band' => $ctaBand,
            'cta_button' => $ctaPrimary,
        ];
    }
}
