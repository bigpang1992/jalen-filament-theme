<?php

namespace App\Support;

use App\Support\Templates\ForumTemplates;
use App\Support\Templates\LandingTemplates;
use App\Support\Templates\OfficialTemplates;
use App\Support\Templates\ShopTemplates;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;

final class FrontTemplates
{
    /**
     * 当前站点类型可见的模板。
     *
     * @return list<array<string, mixed>>
     */
    public static function all(?string $kind = null): array
    {
        $kind ??= SiteKind::current();
        $rows = [];

        foreach (self::definitions() as $row) {
            $kinds = is_array($row['kinds'] ?? null) ? $row['kinds'] : [SiteKind::STARTER];
            if (! in_array($kind, $kinds, true)) {
                continue;
            }
            $rows[] = self::localize(self::normalize($row));
        }

        return $rows;
    }

    /**
     * 全部站点类型的模板（脚本 / 提示词生成用）。
     *
     * @return list<array<string, mixed>>
     */
    public static function every(): array
    {
        return array_values(array_map(
            static fn (array $row): array => self::localize(self::normalize($row)),
            self::definitions(),
        ));
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    public static function groupedByIndustry(): array
    {
        $groups = [];

        foreach (self::all() as $template) {
            $industry = (string) $template['industry'];
            $groups[$industry][] = $template;
        }

        return $groups;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(string $slug, ?string $kind = null): ?array
    {
        foreach (self::all($kind) as $template) {
            if ($template['slug'] === $slug) {
                return $template;
            }
        }

        return null;
    }

    public static function findAny(string $slug): ?array
    {
        foreach (self::every() as $template) {
            if ($template['slug'] === $slug) {
                return $template;
            }
        }

        return null;
    }

    public static function belongsToCurrentKind(string $slug): bool
    {
        return self::find($slug) !== null;
    }

    public static function prompt(string $slug): string
    {
        $path = resource_path('ai-prompts/'.$slug.'.md');
        $raw = File::isFile($path) ? trim((string) File::get($path)) : '';
        $locale = FrontLocale::normalize(app()->getLocale());

        if ($locale === 'zh_CN') {
            return $raw;
        }
        if ($locale === 'zh_TW') {
            return $raw === '' ? '' : (string) ZhTw::convert($raw);
        }

        $template = self::findAny($slug) ?? [];

        return trim((string) __('front.templates.prompt_body', [
            'slug' => $slug,
            'title' => (string) ($template['title'] ?? $slug),
            'industry' => (string) ($template['industry'] ?? ''),
            'style' => (string) ($template['style'] ?? ''),
            'summary' => (string) ($template['summary'] ?? ''),
        ]));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function definitions(): array
    {
        return array_merge(
            self::starterDefinitions(),
            OfficialTemplates::definitions(),
            LandingTemplates::definitions(),
            ShopTemplates::definitions(),
            ForumTemplates::definitions(),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function starterDefinitions(): array
    {
        // 合计 20：每行业 1～3 套不同风格；preview 驱动可滚动成品页
        return [
            // —— 科技 ×3 ——
            [
                'slug' => 'tech-aurora',
                'industry' => '科技',
                'style' => '科技感',
                'title' => '科技产品 · 科技感',
                'summary' => '深色渐变英雄区 + 能力三列，适合硬件/平台新品。',
                'tags' => ['落地页', '深色', 'CTA'],
                'layout' => 'hero',
                'tone' => 'dark',
                'preview' => [
                    'brand' => 'NovaPulse',
                    'visual' => 'aurora',
                    'nav' => ['产品', '能力', '安全', '文档'],
                    'kicker' => '硬件平台 · 2026',
                    'headline' => '下一代边缘算力，一眼看懂',
                    'lead' => '把吞吐、延迟与部署路径放进首屏。强对比节奏讲清差异，引导工程师申请试用，而不是堆功能清单。',
                    'section_title' => '产品能力',
                    'section_lead' => '从芯片到控制台，三条主线覆盖上线所需。',
                    'blocks' => [
                        ['title' => '性能可量化', 'text' => '吞吐 / 延迟 / 能耗三指标同屏对照，方便采购与技术共同评估。'],
                        ['title' => '开放集成', 'text' => 'REST / SDK / Webhook 齐备，接现有观测与发布流水线。'],
                        ['title' => '默认安全', 'text' => '传输加密、审计日志与密钥轮换开箱可用。'],
                    ],
                    'stats' => [
                        ['value' => '12ms', 'label' => 'P99 延迟'],
                        ['value' => '99.95%', 'label' => '可用性目标'],
                        ['value' => '40+', 'label' => '生态集成'],
                    ],
                    'quote' => [
                        'text' => '首屏就把我们要的指标讲清楚了，试用申请从两周缩到两天。',
                        'name' => '林研',
                        'role' => '平台架构负责人',
                    ],
                    'cta_band' => '申请试用，跑通你的第一个工作负载',
                    'cta_primary' => '申请试用',
                    'cta_secondary' => '技术白皮书',
                ],
            ],
            [
                'slug' => 'tech-mono',
                'industry' => '科技',
                'style' => '极简',
                'title' => '科技产品 · 极简',
                'summary' => '留白克制、单列叙事，适合工具型产品站。',
                'tags' => ['极简', '工具', '叙事'],
                'layout' => 'split',
                'tone' => 'light',
                'preview' => [
                    'brand' => 'Quiet CLI',
                    'visual' => 'mono',
                    'nav' => ['功能', '安装', '定价'],
                    'kicker' => '开发者工具',
                    'headline' => '少即是多',
                    'lead' => '一句话价值主张，两三条能力，去掉一切噪音。适合终端优先、键盘驱动的工具产品。',
                    'section_title' => '只保留必要能力',
                    'section_lead' => '安装、效率、脚本化——三件事讲完就够。',
                    'blocks' => [
                        ['title' => '安装即用', 'text' => '一条命令完成安装，无冗长引导页与账号墙。'],
                        ['title' => '键盘优先', 'text' => '常用操作有快捷键路径，鼠标是备选不是门槛。'],
                        ['title' => '可脚本化', 'text' => '输出稳定、退出码清晰，方便 CI 与自动化串联。'],
                    ],
                    'stats' => [
                        ['value' => '1 行', 'label' => '安装命令'],
                        ['value' => '0', 'label' => '强制账号'],
                        ['value' => '< 8MB', 'label' => '二进制体积'],
                    ],
                    'cta_band' => '下载开始，三分钟跑通第一个命令',
                    'cta_primary' => '下载开始',
                    'cta_secondary' => '查看文档',
                ],
            ],
            [
                'slug' => 'tech-product',
                'industry' => '科技',
                'style' => '产品卡',
                'title' => '科技产品 · 产品卡',
                'summary' => '卡片式卖点矩阵，适合功能密集的产品介绍。',
                'tags' => ['卡片', '卖点', '矩阵'],
                'layout' => 'docs',
                'tone' => 'light',
                'preview' => [
                    'brand' => 'StackGrid',
                    'visual' => 'cards',
                    'nav' => ['模块', '方案', '客户', '定价'],
                    'kicker' => '产品平台',
                    'headline' => '模块化能力一览',
                    'lead' => '把密集功能拆成可读卡片，方便扫描与对比。适合功能面广、需要「按模块选型」的 B2B 产品。',
                    'section_title' => '核心模块',
                    'section_lead' => '按需启用，不必一次上全套。',
                    'blocks' => [
                        ['title' => '控制台', 'text' => '配置、权限与观测同屏，运营与研发共用视图。'],
                        ['title' => '工作流', 'text' => '把审批、同步、通知串成可版本化的流程。'],
                        ['title' => '插件市场', 'text' => '按行业扩展能力，官方与自建插件并存。'],
                        ['title' => '团队空间', 'text' => '项目隔离、角色继承、审计可追溯。'],
                    ],
                    'stats' => [
                        ['value' => '24', 'label' => '官方插件'],
                        ['value' => '5 分钟', 'label' => '创建工作区'],
                        ['value' => 'SSO', 'label' => '企业登录'],
                    ],
                    'cta_band' => '挑几个模块，先搭一个最小可用环境',
                    'cta_primary' => '免费试用',
                    'cta_secondary' => '模块对比',
                ],
            ],

            // —— SaaS ×2 ——
            [
                'slug' => 'saas-clean',
                'industry' => 'SaaS',
                'style' => '清爽',
                'title' => 'SaaS · 清爽介绍',
                'summary' => '浅蓝清爽布局，突出模块与「免费开始」。',
                'tags' => ['B2B', '模块', '订阅'],
                'layout' => 'hero',
                'tone' => 'light',
                'preview' => [
                    'brand' => 'Teamflow',
                    'visual' => 'saas',
                    'nav' => ['功能', '方案', '客户故事', '定价'],
                    'kicker' => '团队协作 SaaS',
                    'headline' => '团队协作，从今天更轻松',
                    'lead' => '说清为谁、解决什么、怎么开始。清爽浅蓝布局降低认知负担，适合中小团队订阅型产品。',
                    'section_title' => '开箱即用的协作模块',
                    'section_lead' => '工作区、自动化与权限，三块拼成完整日常。',
                    'blocks' => [
                        ['title' => '共享工作区', 'text' => '项目、文档与成员同屏，减少来回切换。'],
                        ['title' => '轻量自动化', 'text' => '重复提醒与状态流转交给规则，人只做判断。'],
                        ['title' => '角色可审计', 'text' => '谁改了什么有迹可循，满足基本合规诉求。'],
                    ],
                    'stats' => [
                        ['value' => '14 天', 'label' => '免费试用'],
                        ['value' => '3 分钟', 'label' => '邀请队友'],
                        ['value' => '98%', 'label' => '客户续费率'],
                    ],
                    'quote' => [
                        'text' => '新同事入职当天就能跟上节奏，不用再口头教一遍工具。',
                        'name' => '周敏',
                        'role' => '运营负责人',
                    ],
                    'cta_band' => '免费开始，随时升级团队席位',
                    'cta_primary' => '免费开始',
                    'cta_secondary' => '对比方案',
                ],
            ],
            [
                'slug' => 'saas-dark',
                'industry' => 'SaaS',
                'style' => '商务暗色',
                'title' => 'SaaS · 商务暗色',
                'summary' => '暗色商务风，适合企业级/数据向产品。',
                'tags' => ['暗色', '企业', '可信'],
                'layout' => 'hero',
                'tone' => 'dark',
                'preview' => [
                    'brand' => 'LedgerOps',
                    'visual' => 'console',
                    'nav' => ['平台', '安全', '集成', '案例'],
                    'kicker' => '企业级运营平台',
                    'headline' => '企业级可靠，决策更有底',
                    'lead' => '暗色商务风强调合规、权限与可观测。语气克制，适合采购与安全团队共同浏览的介绍页。',
                    'section_title' => '治理 · 洞察 · 集成',
                    'section_lead' => '三块能力覆盖企业选型最常问的问题。',
                    'blocks' => [
                        ['title' => '策略治理', 'text' => '审批流、数据分级与变更窗口可配置。'],
                        ['title' => '指标洞察', 'text' => '核心 KPI 与告警阈值同页，异常先被看见。'],
                        ['title' => '企业集成', 'text' => 'SSO、SCIM 与开放 API，嵌进现有身份体系。'],
                    ],
                    'stats' => [
                        ['value' => 'SOC2', 'label' => '合规路径'],
                        ['value' => 'SLA', 'label' => '企业合同'],
                        ['value' => '24/7', 'label' => '值班支持'],
                    ],
                    'cta_band' => '预约演示，带上你的安全清单',
                    'cta_primary' => '预约演示',
                    'cta_secondary' => '安全说明',
                ],
            ],

            // —— 餐饮 ×2 ——
            [
                'slug' => 'restaurant-warm',
                'industry' => '餐饮',
                'style' => '温暖',
                'title' => '餐饮门店 · 温暖',
                'summary' => '暖色到店信息与推荐菜，适合家庭餐厅。',
                'tags' => ['门店', '菜单', '到店'],
                'layout' => 'services',
                'tone' => 'warm',
                'preview' => [
                    'brand' => '邻里小馆',
                    'visual' => 'menu',
                    'nav' => ['今日推荐', '菜单', '订位', '地址'],
                    'kicker' => '家庭餐厅 · 暖色到店',
                    'headline' => '今日推荐，欢迎到店',
                    'lead' => '风味、时段与地址一眼清楚。暖色调适合家庭聚餐与周末到店，少促销贴纸，多真实氛围。',
                    'section_title' => '本店亮点',
                    'section_lead' => '招牌、午市与包间——到店前先心里有数。',
                    'blocks' => [
                        ['title' => '招牌菜', 'text' => '店内人气必点，季节换菜会在首页更新。'],
                        ['title' => '午市套餐', 'text' => '工作日 11:30–13:30，快速用餐不耽误开会。'],
                        ['title' => '包间预订', 'text' => '电话或表单预约，周末请提前一天。'],
                    ],
                    'flow' => ['看推荐', '订位', '到店'],
                    'flow_title' => '到店三步',
                    'stats' => [
                        ['value' => '12 年', 'label' => '老店'],
                        ['value' => '18:00', 'label' => '晚餐高峰'],
                        ['value' => '地铁 5 分', 'label' => '步行'],
                    ],
                    'cta_band' => '先看时段，再订一张顺手的桌',
                    'cta_primary' => '查看地址时段',
                    'cta_secondary' => '今日菜单',
                ],
            ],
            [
                'slug' => 'restaurant-night',
                'industry' => '餐饮',
                'style' => '夜色精致',
                'title' => '餐饮门店 · 夜色',
                'summary' => '暗色精致风，适合酒吧/夜宵/精酿店。',
                'tags' => ['夜色', '精致', '预订'],
                'layout' => 'hero',
                'tone' => 'dark',
                'preview' => [
                    'brand' => 'Afterglow Bar',
                    'visual' => 'night',
                    'nav' => ['酒单', '小食', '预订', '活动'],
                    'kicker' => '夜色酒吧 · 精酿与特调',
                    'headline' => '夜晚，从一张好桌开始',
                    'lead' => '氛围优先：暗色精致排版突出营业时段与预订入口，适合酒吧、夜宵与精酿小店。',
                    'section_title' => '今晚可以这样过',
                    'blocks' => [
                        ['title' => '吧台精选', 'text' => '季节特调每周轮换，店员可推荐搭配。'],
                        ['title' => '小食拼盘', 'text' => '分享友好，适合两人到四人的轻松局。'],
                        ['title' => '预订桌位', 'text' => '周五周六高峰请提前，散座也可排队。'],
                    ],
                    'stats' => [
                        ['value' => '17:00', 'label' => '开门'],
                        ['value' => '02:00', 'label' => '打烊'],
                        ['value' => '预约优先', 'label' => '周末'],
                    ],
                    'cta_band' => '预订今晚，留一张靠窗或吧台的位置',
                    'cta_primary' => '预订今晚',
                    'cta_secondary' => '酒单概览',
                ],
            ],

            // —— 美业 ×1 ——
            [
                'slug' => 'beauty-soft',
                'industry' => '美业',
                'style' => '柔和',
                'title' => '美业门店 · 柔和',
                'summary' => '柔和粉杏色调，项目与预约引导。',
                'tags' => ['预约', '项目', '门店'],
                'layout' => 'hero',
                'tone' => 'soft',
                'preview' => [
                    'brand' => '柔光护理',
                    'visual' => 'soft',
                    'nav' => ['项目', '团队', '会员', '预约'],
                    'kicker' => '美业门店 · 预约优先',
                    'headline' => '专业护理，从预约开始',
                    'lead' => '柔和粉杏色展示项目与到店体验。少促销贴纸，多说明护理节奏与会员关怀。',
                    'section_title' => '到店项目',
                    'section_lead' => '按肤质与时间选，到店前可先沟通期望。',
                    'blocks' => [
                        ['title' => '皮肤护理', 'text' => '基础清洁到深度护理，疗程可按周预约。'],
                        ['title' => '造型服务', 'text' => '剪染护一站式，首次到店含造型沟通。'],
                        ['title' => '会员关怀', 'text' => '疗程提醒与回访，减少遗忘与空档。'],
                    ],
                    'stats' => [
                        ['value' => '提前 1 天', 'label' => '建议预约'],
                        ['value' => '60–90 分', 'label' => '常见时长'],
                        ['value' => '私密舱', 'label' => '护理空间'],
                    ],
                    'cta_band' => '选好项目，预约你方便的时段',
                    'cta_primary' => '预约到店',
                    'cta_secondary' => '了解项目',
                ],
            ],

            // —— 教育 ×1 ——
            [
                'slug' => 'edu-bright',
                'industry' => '教育',
                'style' => '明亮',
                'title' => '教育培训 · 明亮',
                'summary' => '明亮分区卡片，课程路径与报名入口。',
                'tags' => ['课程', '报名', '路径'],
                'layout' => 'docs',
                'tone' => 'light',
                'preview' => [
                    'brand' => '明径学堂',
                    'visual' => 'cards',
                    'nav' => ['课程', '路径', '师资', '报名'],
                    'kicker' => '培训机构 · 路径清晰',
                    'headline' => '清晰路径，学有所得',
                    'lead' => '适合谁、学什么、怎么报名先讲明白。明亮卡片分区降低选择焦虑，适合技能培训与兴趣班。',
                    'section_title' => '课程与路径',
                    'section_lead' => '从入门到进阶，每一步都有出口。',
                    'blocks' => [
                        ['title' => '入门班', 'text' => '零基础路径，两周建立最小可展示作品。'],
                        ['title' => '进阶班', 'text' => '项目驱动，带作品集与阶段评审。'],
                        ['title' => '师资背景', 'text' => '实战经历可追溯，公开授课大纲。'],
                        ['title' => '报名开课', 'text' => '下期开课时间、名额与退费规则透明。'],
                    ],
                    'stats' => [
                        ['value' => '12 周', 'label' => '标准学期'],
                        ['value' => '小班', 'label' => '≤ 16 人'],
                        ['value' => '作品集', 'label' => '结业产出'],
                    ],
                    'cta_band' => '先看适合你的路径，再提交报名意向',
                    'cta_primary' => '查看开课',
                    'cta_secondary' => '下载大纲',
                ],
            ],

            // —— 医疗 ×1 ——
            [
                'slug' => 'clinic-calm',
                'industry' => '医疗',
                'style' => '冷静专业',
                'title' => '医疗门诊 · 冷静',
                'summary' => '冷静青绿，科室/须知/预约（静态介绍）。',
                'tags' => ['门诊', '须知', '预约'],
                'layout' => 'docs',
                'tone' => 'calm',
                'preview' => [
                    'brand' => '安行门诊',
                    'visual' => 'calm',
                    'nav' => ['科室', '须知', '预约', '交通'],
                    'kicker' => '门诊介绍 · 信息透明',
                    'headline' => '安心就诊，信息透明',
                    'lead' => '冷静青绿传达专业与克制。服务范围、须知与预约渠道清楚呈现；避免夸张诊疗承诺。',
                    'section_title' => '就诊前请先了解',
                    'section_lead' => '静态介绍页，真实预约可接电话或医院系统。',
                    'blocks' => [
                        ['title' => '门诊服务', 'text' => '常见科室与服务范围说明，不含疗效承诺。'],
                        ['title' => '就诊须知', 'text' => '需携带材料、时段建议与注意事项。'],
                        ['title' => '预约方式', 'text' => '电话 / 线上入口并列，减少临柜排队。'],
                        ['title' => '交通停车', 'text' => '公交、地铁与停车提示，方便陪同家人。'],
                    ],
                    'stats' => [
                        ['value' => '工作日', 'label' => '常规门诊'],
                        ['value' => '提前预约', 'label' => '建议'],
                        ['value' => '无夸大宣传', 'label' => '内容原则'],
                    ],
                    'cta_band' => '先读须知，再选择合适的预约渠道',
                    'cta_primary' => '预约咨询',
                    'cta_secondary' => '就诊须知',
                ],
            ],

            // —— 房产 ×1 ——
            [
                'slug' => 'realty-trust',
                'industry' => '房产',
                'style' => '信赖',
                'title' => '房产中介 · 信赖',
                'summary' => '中性信赖色，房源卡片与委托入口。',
                'tags' => ['房源', '委托', '区域'],
                'layout' => 'portfolio',
                'tone' => 'light',
                'preview' => [
                    'brand' => '安居顾问',
                    'visual' => 'listings',
                    'nav' => ['房源', '区域', '委托', '关于'],
                    'kicker' => '房产中介 · 信赖叙事',
                    'headline' => '精选房源，委托省心',
                    'lead' => '中性信赖色 + 房源卡片示意。真实数据可后续接到后台 Resource；本页先把委托入口与区域印象讲清。',
                    'section_title' => '本周精选',
                    'section_lead' => '卡片仅为示意，上线后可替换为真实房源。',
                    'blocks' => [
                        ['title' => '河景两居', 'text' => '近地铁，采光好，适合首次置业。'],
                        ['title' => '园区三居', 'text' => '学区友好，社区配套成熟。'],
                        ['title' => '商办精装', 'text' => '即租即用，适合团队扩容。'],
                    ],
                    'stats' => [
                        ['value' => '200+', 'label' => '在售示意'],
                        ['value' => '同城', 'label' => '服务范围'],
                        ['value' => '专人', 'label' => '带看陪同'],
                    ],
                    'cta_band' => '留下意向，顾问帮你筛一轮',
                    'cta_primary' => '委托看房',
                    'cta_secondary' => '区域介绍',
                ],
            ],

            // —— 法律 ×1 ——
            [
                'slug' => 'law-formal',
                'industry' => '法律',
                'style' => '正式',
                'title' => '律师事务所 · 正式',
                'summary' => '深墨正式排版，业务领域与咨询入口。',
                'tags' => ['业务领域', '咨询', '克制'],
                'layout' => 'services',
                'tone' => 'formal',
                'preview' => [
                    'brand' => '衡正律师事务所',
                    'visual' => 'formal',
                    'nav' => ['业务领域', '团队', '资讯', '咨询'],
                    'kicker' => '律师事务所 · 正式克制',
                    'headline' => '专业服务，边界清晰',
                    'lead' => '深墨正式排版展示业务领域与咨询方式。不做结果保证，强调流程清晰与沟通边界。',
                    'section_title' => '主要业务领域',
                    'blocks' => [
                        ['title' => '公司合规', 'text' => '治理结构、合同审查与日常合规辅导。'],
                        ['title' => '争议解决', 'text' => '协商、仲裁与诉讼路径评估。'],
                        ['title' => '知识产权', 'text' => '商标、专利与商业秘密保护路径。'],
                    ],
                    'flow' => ['初咨', '委托', '办理', '结案'],
                    'flow_title' => '委托流程',
                    'stats' => [
                        ['value' => '初咨预约', 'label' => '先沟通'],
                        ['value' => '书面确认', 'label' => '委托范围'],
                        ['value' => '阶段汇报', 'label' => '进度可见'],
                    ],
                    'cta_band' => '预约咨询，先厘清问题边界',
                    'cta_primary' => '预约咨询',
                    'cta_secondary' => '业务领域',
                ],
            ],

            // —— 作品集 ×2 ——
            [
                'slug' => 'portfolio-grid',
                'industry' => '作品集',
                'style' => '网格',
                'title' => '个人作品集 · 网格',
                'summary' => '作品三列网格，适合视觉向个人站。',
                'tags' => ['网格', '案例', '个人'],
                'layout' => 'portfolio',
                'tone' => 'light',
                'preview' => [
                    'brand' => 'Studio Lin',
                    'visual' => 'grid',
                    'nav' => ['作品', '关于', '服务', '联系'],
                    'kicker' => '视觉设计师 · 作品集',
                    'headline' => '精选项目',
                    'lead' => '三列网格先静态占位，再接到内容管理。适合视觉向个人站与小型工作室展示。',
                    'section_title' => '近期作品',
                    'section_lead' => '点击卡片可接到案例详情（上线后）。',
                    'blocks' => [
                        ['title' => '项目 Alpha', 'text' => '品牌站改版 · 视觉系统重建'],
                        ['title' => '项目 Beta', 'text' => '内容运营落地页 · 活动转化'],
                        ['title' => '项目 Gamma', 'text' => 'Agent 协作工具 · 产品介绍'],
                    ],
                    'stats' => [
                        ['value' => '30+', 'label' => '交付项目'],
                        ['value' => '8 年', 'label' => '从业'],
                        ['value' => '远程友好', 'label' => '合作方式'],
                    ],
                    'cta_band' => '有合适的项目，欢迎来信聊聊',
                    'cta_primary' => '联系合作',
                    'cta_secondary' => '下载简历',
                ],
            ],
            [
                'slug' => 'portfolio-editorial',
                'industry' => '作品集',
                'style' => '编辑风',
                'title' => '个人作品集 · 编辑风',
                'summary' => '大标题长文案节奏，适合写作者/策略人。',
                'tags' => ['编辑', '叙事', '长文'],
                'layout' => 'split',
                'tone' => 'ink',
                'preview' => [
                    'brand' => '叙事笔记',
                    'visual' => 'editorial',
                    'nav' => ['文章', '项目', '约稿', '关于'],
                    'kicker' => '写作者 / 策略人',
                    'headline' => '用故事组织作品',
                    'lead' => '少图多字，强调观点与过程。编辑风排版适合内容创作者、策略顾问与长文作者。',
                    'section_title' => '写作与项目',
                    'blocks' => [
                        ['title' => '研究笔记', 'text' => '从问题定义到资料筛选的公开过程。'],
                        ['title' => '方案演进', 'text' => '迭代记录与否决选项一并保留。'],
                        ['title' => '结果复盘', 'text' => '可量化收获与可复用方法。'],
                    ],
                    'stats' => [
                        ['value' => '长文', 'label' => '主形式'],
                        ['value' => '季度', 'label' => '专题节奏'],
                        ['value' => '约稿开放', 'label' => '合作'],
                    ],
                    'cta_band' => '从一篇精选读起，或直接约一次通话',
                    'cta_primary' => '阅读精选',
                    'cta_secondary' => '约稿合作',
                ],
            ],

            // —— 咨询 ×1 ——
            [
                'slug' => 'consult-studio',
                'industry' => '咨询',
                'style' => '工作室',
                'title' => '咨询工作室',
                'summary' => '服务清单 + 四步流程，适合设计/咨询工作室。',
                'tags' => ['服务', '流程', '约谈'],
                'layout' => 'services',
                'tone' => 'warm',
                'preview' => [
                    'brand' => '北岸咨询',
                    'visual' => 'studio',
                    'nav' => ['服务', '流程', '案例', '约谈'],
                    'kicker' => '设计 / 咨询工作室',
                    'headline' => '把模糊需求变成可交付方案',
                    'lead' => '服务项与合作步骤一眼看清。适合设计顾问、品牌咨询与小型策略工作室。',
                    'section_title' => '服务清单',
                    'blocks' => [
                        ['title' => '诊断访谈', 'text' => '目标、约束与成功标准一次对齐。'],
                        ['title' => '方案设计', 'text' => '范围、里程碑与验收标准书面化。'],
                        ['title' => '陪跑落地', 'text' => '按迭代交付，过程可复盘。'],
                    ],
                    'flow' => ['沟通', '方案', '执行', '复盘'],
                    'flow_title' => '合作四步',
                    'stats' => [
                        ['value' => '2–6 周', 'label' => '常见周期'],
                        ['value' => '书面范围', 'label' => '启动前'],
                        ['value' => '远程 / 到场', 'label' => '可选'],
                    ],
                    'quote' => [
                        'text' => '第一次访谈就把边界谈清了，后面几乎没有范围漂移。',
                        'name' => '陈可',
                        'role' => '创业公司 COO',
                    ],
                    'cta_band' => '预约 30 分钟沟通，确认是否合适',
                    'cta_primary' => '预约沟通',
                    'cta_secondary' => '服务说明',
                ],
            ],

            // —— 电商品牌 ×1 ——
            [
                'slug' => 'brand-story',
                'industry' => '电商品牌',
                'style' => '品牌故事',
                'title' => '电商品牌介绍',
                'summary' => '品牌故事 + 系列卡片（非完整商城）。',
                'tags' => ['品牌', '系列', '种草'],
                'layout' => 'portfolio',
                'tone' => 'warm',
                'preview' => [
                    'brand' => '山野造物',
                    'visual' => 'brand',
                    'nav' => ['故事', '系列', '门店', '购买'],
                    'kicker' => '电商品牌 · 种草介绍',
                    'headline' => '系列好物，讲清为什么买',
                    'lead' => '品牌故事 + 系列卡片，不是完整商城。下单可外链到店铺或小程序，本页专注种草与系列说明。',
                    'section_title' => '本季系列',
                    'blocks' => [
                        ['title' => '经典系列', 'text' => '常青款，适合第一次认识品牌。'],
                        ['title' => '季节限定', 'text' => '当期主推，库存与发售窗口有限。'],
                        ['title' => '礼盒组合', 'text' => '送礼场景打包，含手写卡片选项。'],
                    ],
                    'stats' => [
                        ['value' => '自有工厂', 'label' => '品质可控'],
                        ['value' => '7 天', 'label' => '无忧退换'],
                        ['value' => '外链下单', 'label' => '店铺'],
                    ],
                    'cta_band' => '喜欢系列故事，就去店铺看看现货',
                    'cta_primary' => '去店铺看看',
                    'cta_secondary' => '品牌故事',
                ],
            ],

            // —— 活动 ×1 ——
            [
                'slug' => 'event-stage',
                'industry' => '活动',
                'style' => '舞台感',
                'title' => '活动 / 峰会',
                'summary' => '舞台感日程与报名 CTA。',
                'tags' => ['日程', '嘉宾', '报名'],
                'layout' => 'event',
                'tone' => 'violet',
                'preview' => [
                    'brand' => '前沿峰会',
                    'visual' => 'stage',
                    'nav' => ['议程', '嘉宾', '场馆', '报名'],
                    'kicker' => '行业峰会 · 舞台感',
                    'headline' => '一天看清行业下一步',
                    'lead' => '时间地点、议程与报名集中呈现。舞台感紫调适合峰会、发布会与城市行业日。',
                    'meta' => '示例：2026 · 城市会展中心 · 全天',
                    'section_title' => '议程亮点',
                    'blocks' => [
                        ['title' => '主旨演讲', 'text' => '趋势与实践，开场定调。'],
                        ['title' => '圆桌对谈', 'text' => '多视角交锋，观众可提问。'],
                        ['title' => '交流网络', 'text' => '同业连接与展台漫步。'],
                    ],
                    'stats' => [
                        ['value' => '1 天', 'label' => '会期'],
                        ['value' => '12+', 'label' => '嘉宾席'],
                        ['value' => '早鸟', 'label' => '报名优惠'],
                    ],
                    'cta_band' => '名额有限，先锁定你的席位',
                    'cta_primary' => '立即报名',
                    'cta_secondary' => '查看议程',
                ],
            ],

            // —— 公益 ×1 ——
            [
                'slug' => 'nonprofit-hope',
                'industry' => '公益',
                'style' => '希望感',
                'title' => '非营利 / 公益',
                'summary' => '使命、项目与参与方式。',
                'tags' => ['使命', '项目', '参与'],
                'layout' => 'hero',
                'tone' => 'calm',
                'preview' => [
                    'brand' => '同行公益',
                    'visual' => 'hope',
                    'nav' => ['使命', '项目', '进展', '参与'],
                    'kicker' => '非营利组织 · 希望感',
                    'headline' => '把善意变成可持续行动',
                    'lead' => '讲清在做的事，以及如何参与。冷静希望感配色，避免煽情堆砌，强调透明进展与可执行参与路径。',
                    'section_title' => '我们在做的事',
                    'blocks' => [
                        ['title' => '在地项目', 'text' => '与社区和伙伴长期协作，不追求短期曝光。'],
                        ['title' => '透明进展', 'text' => '阶段摘要定期公开，欢迎监督。'],
                        ['title' => '参与方式', 'text' => '志愿、捐赠与技能支持多路径可选。'],
                    ],
                    'stats' => [
                        ['value' => '公开报告', 'label' => '年度'],
                        ['value' => '多地', 'label' => '在地协作'],
                        ['value' => '可小额', 'label' => '参与门槛'],
                    ],
                    'cta_band' => '先了解项目，再选择适合你的参与方式',
                    'cta_primary' => '了解如何参与',
                    'cta_secondary' => '看项目进展',
                ],
            ],

            // —— 本地服务 ×1 ——
            [
                'slug' => 'local-handy',
                'industry' => '本地服务',
                'style' => '务实',
                'title' => '家政 / 维修',
                'summary' => '服务范围、流程与来电引导。',
                'tags' => ['家政', '维修', '响应'],
                'layout' => 'services',
                'tone' => 'warm',
                'preview' => [
                    'brand' => '快手家政',
                    'visual' => 'local',
                    'nav' => ['服务', '流程', '区域', '电话'],
                    'kicker' => '本地服务 · 务实响应',
                    'headline' => '上门服务，范围与时效说清楚',
                    'lead' => '覆盖区域与常见项目写明白，减少来回确认。适合家政、维修与到家服务介绍页。',
                    'section_title' => '常见服务',
                    'blocks' => [
                        ['title' => '日常保洁', 'text' => '按户型示意时长与报价区间。'],
                        ['title' => '家电维修', 'text' => '预约检测，确认后再施工。'],
                        ['title' => '应急疏通', 'text' => '工作时段优先响应，夜间另议。'],
                    ],
                    'flow' => ['描述问题', '报价', '上门', '回访'],
                    'flow_title' => '服务流程',
                    'stats' => [
                        ['value' => '同城', 'label' => '服务区'],
                        ['value' => '当日', 'label' => '可约时段'],
                        ['value' => '回访', 'label' => '售后'],
                    ],
                    'cta_band' => '打电话说清问题，我们先给大致区间',
                    'cta_primary' => '电话预约',
                    'cta_secondary' => '服务范围',
                ],
            ],

            // —— 住宿 ×1 ——
            [
                'slug' => 'stay-cozy',
                'industry' => '住宿',
                'style' => '温馨',
                'title' => '酒店 / 民宿',
                'summary' => '房型亮点与预订引导（静态介绍）。',
                'tags' => ['房型', '周边', '预订'],
                'layout' => 'portfolio',
                'tone' => 'soft',
                'preview' => [
                    'brand' => '山居一晚',
                    'visual' => 'stay',
                    'nav' => ['房型', '周边', '设施', '预订'],
                    'kicker' => '民宿 / 精品酒店',
                    'headline' => '住得舒服，信息先到位',
                    'lead' => '房型与周边先讲清；预订可外链 OTA 或电话确认。温馨软色适合民宿与小型精品酒店。',
                    'section_title' => '房型亮点',
                    'blocks' => [
                        ['title' => '山景大床', 'text' => '安静景观，适合二人短住。'],
                        ['title' => '家庭套房', 'text' => '空间充足，可加婴儿床。'],
                        ['title' => '商务单间', 'text' => '桌椅与网络友好，适合短差。'],
                    ],
                    'stats' => [
                        ['value' => '含早', 'label' => '可选'],
                        ['value' => '停车', 'label' => '院内'],
                        ['value' => '延迟退房', 'label' => '视空房'],
                    ],
                    'cta_band' => '查空房或直接电话确认入住',
                    'cta_primary' => '查询空房',
                    'cta_secondary' => '周边推荐',
                ],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private static function normalize(array $row): array
    {
        $row['kinds'] = is_array($row['kinds'] ?? null) && $row['kinds'] !== []
            ? array_values($row['kinds'])
            : [SiteKind::STARTER];
        $row['category'] = $row['industry'];
        $row['accent'] = $row['tone'] ?? 'teal';
        $row['preview_view'] = is_string($row['preview_view'] ?? null) && $row['preview_view'] !== ''
            ? $row['preview_view']
            : 'front.templates.previews.shell';

        $preview = is_array($row['preview'] ?? null) ? $row['preview'] : [];
        $preview['brand'] = $preview['brand'] ?? ((string) ($row['industry'] ?? '品牌').'示例');
        $preview['nav'] = $preview['nav'] ?? ['首页', '亮点', '联系'];
        $preview['visual'] = $preview['visual'] ?? ($row['layout'] ?? 'hero');
        $preview['section_title'] = $preview['section_title'] ?? '为什么选择我们';
        $preview['cta_band'] = $preview['cta_band'] ?? '准备好了？从这一步开始。';
        $row['preview'] = $preview;

        return $row;
    }

    /**
     * 非 zh_CN 时用 lang/{locale}/front_templates.php 覆盖文案；缺键时回退英文。
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private static function localize(array $row): array
    {
        $slug = (string) ($row['slug'] ?? '');
        if ($slug === '') {
            return $row;
        }

        $locale = FrontLocale::normalize(app()->getLocale());
        if ($locale === 'zh_CN' || $locale === '') {
            unset($row['locales']);

            return $row;
        }
        if ($locale === 'zh_TW') {
            $converted = self::convertTree($row);
            unset($converted['locales']);

            return $converted;
        }

        $t = null;
        $locales = is_array($row['locales'] ?? null) ? $row['locales'] : [];
        $key = 'front_templates.'.$slug;
        if (Lang::has($key)) {
            $translated = trans($key);
            $t = is_array($translated) ? $translated : null;
        } elseif (isset($locales[$locale]) && is_array($locales[$locale])) {
            $t = $locales[$locale];
        }

        unset($row['locales']);

        if (! is_array($t) && $locale !== 'en') {
            if (Lang::has($key, 'en')) {
                $translated = trans($key, [], 'en');
                $t = is_array($translated) ? $translated : null;
            } elseif (isset($locales['en']) && is_array($locales['en'])) {
                $t = $locales['en'];
            }
        }

        if (! is_array($t) && $locale === 'en' && isset($locales['en']) && is_array($locales['en'])) {
            $t = $locales['en'];
        }

        if (! is_array($t)) {
            return $row;
        }

        foreach (['industry', 'style', 'title', 'summary'] as $field) {
            if (isset($t[$field]) && is_string($t[$field]) && $t[$field] !== '') {
                $row[$field] = $t[$field];
            }
        }

        if (isset($t['tags']) && is_array($t['tags'])) {
            $row['tags'] = array_values($t['tags']);
        }

        if (isset($t['preview']) && is_array($t['preview'])) {
            $row['preview'] = self::mergePreview(
                is_array($row['preview'] ?? null) ? $row['preview'] : [],
                $t['preview'],
            );
        }

        if (isset($t['content']) && is_array($t['content'])) {
            $row['content'] = self::mergeTree(
                is_array($row['content'] ?? null) ? $row['content'] : [],
                $t['content'],
            );
        }

        $row['category'] = $row['industry'];

        return $row;
    }

    /**
     * @param  array<string, mixed>  $base
     * @param  array<string, mixed>  $overlay
     * @return array<string, mixed>
     */
    private static function mergePreview(array $base, array $overlay): array
    {
        foreach ($overlay as $key => $value) {
            if ($key === 'blocks' && is_array($value)) {
                $blocks = is_array($base['blocks'] ?? null) ? $base['blocks'] : [];
                foreach ($value as $i => $block) {
                    if (! is_array($block)) {
                        continue;
                    }
                    $blocks[$i] = array_merge(
                        is_array($blocks[$i] ?? null) ? $blocks[$i] : [],
                        $block,
                    );
                }
                $base['blocks'] = $blocks;

                continue;
            }

            if ($key === 'stats' && is_array($value)) {
                $stats = is_array($base['stats'] ?? null) ? $base['stats'] : [];
                foreach ($value as $i => $stat) {
                    if (! is_array($stat)) {
                        continue;
                    }
                    $stats[$i] = array_merge(
                        is_array($stats[$i] ?? null) ? $stats[$i] : [],
                        $stat,
                    );
                }
                $base['stats'] = $stats;

                continue;
            }

            if ($key === 'quote' && is_array($value)) {
                $base['quote'] = array_merge(
                    is_array($base['quote'] ?? null) ? $base['quote'] : [],
                    $value,
                );

                continue;
            }

            if (in_array($key, ['news', 'cases', 'products', 'product_categories'], true) && is_array($value)) {
                $items = is_array($base[$key] ?? null) ? $base[$key] : [];
                foreach ($value as $i => $item) {
                    if (! is_array($item)) {
                        continue;
                    }
                    $items[$i] = array_merge(
                        is_array($items[$i] ?? null) ? $items[$i] : [],
                        $item,
                    );
                }
                $base[$key] = $items;

                continue;
            }

            $base[$key] = $value;
        }

        return $base;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private static function convertTree(array $row): array
    {
        /** @var array<string, mixed> $converted */
        $converted = ZhTw::convert($row);
        $converted['slug'] = $row['slug'] ?? ($converted['slug'] ?? '');
        if (isset($row['layout'])) {
            $converted['layout'] = $row['layout'];
        }
        if (isset($row['tone'])) {
            $converted['tone'] = $row['tone'];
        }
        if (isset($row['preview']['visual'])) {
            $converted['preview']['visual'] = $row['preview']['visual'];
        }
        if (isset($row['kinds'])) {
            $converted['kinds'] = $row['kinds'];
        }
        if (isset($row['slug'])) {
            $converted['slug'] = $row['slug'];
        }

        return $converted;
    }

    /**
     * @param  array<string, mixed>  $base
     * @param  array<string, mixed>  $overlay
     * @return array<string, mixed>
     */
    private static function mergeTree(array $base, array $overlay): array
    {
        foreach ($overlay as $key => $value) {
            if (is_array($value) && isset($base[$key]) && is_array($base[$key]) && self::isAssoc($value)) {
                $base[$key] = self::mergeTree($base[$key], $value);

                continue;
            }
            $base[$key] = $value;
        }

        return $base;
    }

    /**
     * @param  array<mixed>  $value
     */
    private static function isAssoc(array $value): bool
    {
        if ($value === []) {
            return false;
        }

        return array_keys($value) !== range(0, count($value) - 1);
    }
}
