<?php

declare(strict_types=1);

return [
    [
        'slug' => 'saas-clean',
        'industry' => 'SaaS',
        'style' => '清爽',
        'title' => 'SaaS · 清爽介绍',
        'summary' => '浅蓝清爽布局，突出模块与「免费开始」。',
        'tags' => [
            'B2B',
            '模块',
            '订阅',
        ],
        'layout' => 'hero',
        'tone' => 'light',
        'preview' => [
            'brand' => 'Teamflow',
            'visual' => 'saas',
            'nav' => [
                '功能',
                '方案',
                '客户故事',
                '定价',
            ],
            'kicker' => '团队协作 SaaS',
            'headline' => '团队协作，从今天更轻松',
            'lead' => '说清为谁、解决什么、怎么开始。清爽浅蓝布局降低认知负担，适合中小团队订阅型产品。',
            'section_title' => '开箱即用的协作模块',
            'section_lead' => '工作区、自动化与权限，三块拼成完整日常。',
            'blocks' => [
                [
                    'title' => '共享工作区',
                    'text' => '项目、文档与成员同屏，减少来回切换。',
                ],
                [
                    'title' => '轻量自动化',
                    'text' => '重复提醒与状态流转交给规则，人只做判断。',
                ],
                [
                    'title' => '角色可审计',
                    'text' => '谁改了什么有迹可循，满足基本合规诉求。',
                ],
            ],
            'stats' => [
                [
                    'value' => '14 天',
                    'label' => '免费试用',
                ],
                [
                    'value' => '3 分钟',
                    'label' => '邀请队友',
                ],
                [
                    'value' => '98%',
                    'label' => '客户续费率',
                ],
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
        'tags' => [
            '暗色',
            '企业',
            '可信',
        ],
        'layout' => 'hero',
        'tone' => 'dark',
        'preview' => [
            'brand' => 'LedgerOps',
            'visual' => 'console',
            'nav' => [
                '平台',
                '安全',
                '集成',
                '案例',
            ],
            'kicker' => '企业级运营平台',
            'headline' => '企业级可靠，决策更有底',
            'lead' => '暗色商务风强调合规、权限与可观测。语气克制，适合采购与安全团队共同浏览的介绍页。',
            'section_title' => '治理 · 洞察 · 集成',
            'section_lead' => '三块能力覆盖企业选型最常问的问题。',
            'blocks' => [
                [
                    'title' => '策略治理',
                    'text' => '审批流、数据分级与变更窗口可配置。',
                ],
                [
                    'title' => '指标洞察',
                    'text' => '核心 KPI 与告警阈值同页，异常先被看见。',
                ],
                [
                    'title' => '企业集成',
                    'text' => 'SSO、SCIM 与开放 API，嵌进现有身份体系。',
                ],
            ],
            'stats' => [
                [
                    'value' => 'SOC2',
                    'label' => '合规路径',
                ],
                [
                    'value' => 'SLA',
                    'label' => '企业合同',
                ],
                [
                    'value' => '24/7',
                    'label' => '值班支持',
                ],
            ],
            'cta_band' => '预约演示，带上你的安全清单',
            'cta_primary' => '预约演示',
            'cta_secondary' => '安全说明',
        ],
    ],
];
