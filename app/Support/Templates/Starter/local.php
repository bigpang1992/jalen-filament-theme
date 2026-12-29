<?php

declare(strict_types=1);

return [
    [
        'slug' => 'local-handy',
        'industry' => '本地服务',
        'style' => '务实',
        'title' => '家政 / 维修',
        'summary' => '服务范围、流程与来电引导。',
        'tags' => [
            '家政',
            '维修',
            '响应',
        ],
        'layout' => 'services',
        'tone' => 'warm',
        'preview' => [
            'brand' => '快手家政',
            'visual' => 'local',
            'nav' => [
                '服务',
                '流程',
                '区域',
                '电话',
            ],
            'kicker' => '本地服务 · 务实响应',
            'headline' => '上门服务，范围与时效说清楚',
            'lead' => '覆盖区域与常见项目写明白，减少来回确认。适合家政、维修与到家服务介绍页。',
            'section_title' => '常见服务',
            'blocks' => [
                [
                    'title' => '日常保洁',
                    'text' => '按户型示意时长与报价区间。',
                ],
                [
                    'title' => '家电维修',
                    'text' => '预约检测，确认后再施工。',
                ],
                [
                    'title' => '应急疏通',
                    'text' => '工作时段优先响应，夜间另议。',
                ],
            ],
            'flow' => [
                '描述问题',
                '报价',
                '上门',
                '回访',
            ],
            'flow_title' => '服务流程',
            'stats' => [
                [
                    'value' => '同城',
                    'label' => '服务区',
                ],
                [
                    'value' => '当日',
                    'label' => '可约时段',
                ],
                [
                    'value' => '回访',
                    'label' => '售后',
                ],
            ],
            'cta_band' => '打电话说清问题，我们先给大致区间',
            'cta_primary' => '电话预约',
            'cta_secondary' => '服务范围',
        ],
    ],
];
