<?php

declare(strict_types=1);

return [
    [
        'slug' => 'portfolio-grid',
        'industry' => '作品集',
        'style' => '网格',
        'title' => '个人作品集 · 网格',
        'summary' => '作品三列网格，适合视觉向个人站。',
        'tags' => [
            '网格',
            '案例',
            '个人',
        ],
        'layout' => 'portfolio',
        'tone' => 'light',
        'preview' => [
            'brand' => 'Studio Lin',
            'visual' => 'grid',
            'nav' => [
                '作品',
                '关于',
                '服务',
                '联系',
            ],
            'kicker' => '视觉设计师 · 作品集',
            'headline' => '精选项目',
            'lead' => '三列网格先静态占位，再接到内容管理。适合视觉向个人站与小型工作室展示。',
            'section_title' => '近期作品',
            'section_lead' => '点击卡片可接到案例详情（上线后）。',
            'blocks' => [
                [
                    'title' => '项目 Alpha',
                    'text' => '品牌站改版 · 视觉系统重建',
                ],
                [
                    'title' => '项目 Beta',
                    'text' => '内容运营落地页 · 活动转化',
                ],
                [
                    'title' => '项目 Gamma',
                    'text' => 'Agent 协作工具 · 产品介绍',
                ],
            ],
            'stats' => [
                [
                    'value' => '30+',
                    'label' => '交付项目',
                ],
                [
                    'value' => '8 年',
                    'label' => '从业',
                ],
                [
                    'value' => '远程友好',
                    'label' => '合作方式',
                ],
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
        'tags' => [
            '编辑',
            '叙事',
            '长文',
        ],
        'layout' => 'split',
        'tone' => 'ink',
        'preview' => [
            'brand' => '叙事笔记',
            'visual' => 'editorial',
            'nav' => [
                '文章',
                '项目',
                '约稿',
                '关于',
            ],
            'kicker' => '写作者 / 策略人',
            'headline' => '用故事组织作品',
            'lead' => '少图多字，强调观点与过程。编辑风排版适合内容创作者、策略顾问与长文作者。',
            'section_title' => '写作与项目',
            'blocks' => [
                [
                    'title' => '研究笔记',
                    'text' => '从问题定义到资料筛选的公开过程。',
                ],
                [
                    'title' => '方案演进',
                    'text' => '迭代记录与否决选项一并保留。',
                ],
                [
                    'title' => '结果复盘',
                    'text' => '可量化收获与可复用方法。',
                ],
            ],
            'stats' => [
                [
                    'value' => '长文',
                    'label' => '主形式',
                ],
                [
                    'value' => '季度',
                    'label' => '专题节奏',
                ],
                [
                    'value' => '约稿开放',
                    'label' => '合作',
                ],
            ],
            'cta_band' => '从一篇精选读起，或直接约一次通话',
            'cta_primary' => '阅读精选',
            'cta_secondary' => '约稿合作',
        ],
    ],
];
