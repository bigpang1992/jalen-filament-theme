<?php

declare(strict_types=1);

return [
    [
        'slug' => 'event-stage',
        'industry' => '活动',
        'style' => '舞台感',
        'title' => '活动 / 峰会',
        'summary' => '舞台感日程与报名 CTA。',
        'tags' => [
            '日程',
            '嘉宾',
            '报名',
        ],
        'layout' => 'event',
        'tone' => 'violet',
        'preview' => [
            'brand' => '前沿峰会',
            'visual' => 'stage',
            'nav' => [
                '议程',
                '嘉宾',
                '场馆',
                '报名',
            ],
            'kicker' => '行业峰会 · 舞台感',
            'headline' => '一天看清行业下一步',
            'lead' => '时间地点、议程与报名集中呈现。舞台感紫调适合峰会、发布会与城市行业日。',
            'meta' => '示例：2026 · 城市会展中心 · 全天',
            'section_title' => '议程亮点',
            'blocks' => [
                [
                    'title' => '主旨演讲',
                    'text' => '趋势与实践，开场定调。',
                ],
                [
                    'title' => '圆桌对谈',
                    'text' => '多视角交锋，观众可提问。',
                ],
                [
                    'title' => '交流网络',
                    'text' => '同业连接与展台漫步。',
                ],
            ],
            'stats' => [
                [
                    'value' => '1 天',
                    'label' => '会期',
                ],
                [
                    'value' => '12+',
                    'label' => '嘉宾席',
                ],
                [
                    'value' => '早鸟',
                    'label' => '报名优惠',
                ],
            ],
            'cta_band' => '名额有限，先锁定你的席位',
            'cta_primary' => '立即报名',
            'cta_secondary' => '查看议程',
        ],
    ],
];
