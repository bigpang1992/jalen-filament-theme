<?php

declare(strict_types=1);

return [
    [
        'slug' => 'tech-aurora',
        'industry' => '科技',
        'style' => '科技感',
        'title' => '科技产品 · 科技感',
        'summary' => '深色渐变英雄区 + 能力三列，适合硬件/平台新品。',
        'tags' => [
            '落地页',
            '深色',
            'CTA',
        ],
        'layout' => 'hero',
        'tone' => 'dark',
        'preview' => [
            'brand' => 'NovaPulse',
            'visual' => 'aurora',
            'nav' => [
                '产品',
                '能力',
                '安全',
                '文档',
            ],
            'kicker' => '硬件平台 · 2026',
            'headline' => '下一代边缘算力，一眼看懂',
            'lead' => '把吞吐、延迟与部署路径放进首屏。强对比节奏讲清差异，引导工程师申请试用，而不是堆功能清单。',
            'section_title' => '产品能力',
            'section_lead' => '从芯片到控制台，三条主线覆盖上线所需。',
            'blocks' => [
                [
                    'title' => '性能可量化',
                    'text' => '吞吐 / 延迟 / 能耗三指标同屏对照，方便采购与技术共同评估。',
                ],
                [
                    'title' => '开放集成',
                    'text' => 'REST / SDK / Webhook 齐备，接现有观测与发布流水线。',
                ],
                [
                    'title' => '默认安全',
                    'text' => '传输加密、审计日志与密钥轮换开箱可用。',
                ],
            ],
            'stats' => [
                [
                    'value' => '12ms',
                    'label' => 'P99 延迟',
                ],
                [
                    'value' => '99.95%',
                    'label' => '可用性目标',
                ],
                [
                    'value' => '40+',
                    'label' => '生态集成',
                ],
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
        'tags' => [
            '极简',
            '工具',
            '叙事',
        ],
        'layout' => 'split',
        'tone' => 'light',
        'preview' => [
            'brand' => 'Quiet CLI',
            'visual' => 'mono',
            'nav' => [
                '功能',
                '安装',
                '定价',
            ],
            'kicker' => '开发者工具',
            'headline' => '少即是多',
            'lead' => '一句话价值主张，两三条能力，去掉一切噪音。适合终端优先、键盘驱动的工具产品。',
            'section_title' => '只保留必要能力',
            'section_lead' => '安装、效率、脚本化——三件事讲完就够。',
            'blocks' => [
                [
                    'title' => '安装即用',
                    'text' => '一条命令完成安装，无冗长引导页与账号墙。',
                ],
                [
                    'title' => '键盘优先',
                    'text' => '常用操作有快捷键路径，鼠标是备选不是门槛。',
                ],
                [
                    'title' => '可脚本化',
                    'text' => '输出稳定、退出码清晰，方便 CI 与自动化串联。',
                ],
            ],
            'stats' => [
                [
                    'value' => '1 行',
                    'label' => '安装命令',
                ],
                [
                    'value' => '0',
                    'label' => '强制账号',
                ],
                [
                    'value' => '< 8MB',
                    'label' => '二进制体积',
                ],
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
        'tags' => [
            '卡片',
            '卖点',
            '矩阵',
        ],
        'layout' => 'docs',
        'tone' => 'light',
        'preview' => [
            'brand' => 'StackGrid',
            'visual' => 'cards',
            'nav' => [
                '模块',
                '方案',
                '客户',
                '定价',
            ],
            'kicker' => '产品平台',
            'headline' => '模块化能力一览',
            'lead' => '把密集功能拆成可读卡片，方便扫描与对比。适合功能面广、需要「按模块选型」的 B2B 产品。',
            'section_title' => '核心模块',
            'section_lead' => '按需启用，不必一次上全套。',
            'blocks' => [
                [
                    'title' => '控制台',
                    'text' => '配置、权限与观测同屏，运营与研发共用视图。',
                ],
                [
                    'title' => '工作流',
                    'text' => '把审批、同步、通知串成可版本化的流程。',
                ],
                [
                    'title' => '插件市场',
                    'text' => '按行业扩展能力，官方与自建插件并存。',
                ],
                [
                    'title' => '团队空间',
                    'text' => '项目隔离、角色继承、审计可追溯。',
                ],
            ],
            'stats' => [
                [
                    'value' => '24',
                    'label' => '官方插件',
                ],
                [
                    'value' => '5 分钟',
                    'label' => '创建工作区',
                ],
                [
                    'value' => 'SSO',
                    'label' => '企业登录',
                ],
            ],
            'cta_band' => '挑几个模块，先搭一个最小可用环境',
            'cta_primary' => '免费试用',
            'cta_secondary' => '模块对比',
        ],
    ],
];
