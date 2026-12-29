<?php

declare(strict_types=1);

return [
    [
        'slug' => 'clinic-calm',
        'industry' => '医疗',
        'style' => '冷静专业',
        'title' => '医疗门诊 · 冷静',
        'summary' => '冷静青绿，科室/须知/预约（静态介绍）。',
        'tags' => [
            '门诊',
            '须知',
            '预约',
        ],
        'layout' => 'docs',
        'tone' => 'calm',
        'preview' => [
            'brand' => '安行门诊',
            'visual' => 'calm',
            'nav' => [
                '科室',
                '须知',
                '预约',
                '交通',
            ],
            'kicker' => '门诊介绍 · 信息透明',
            'headline' => '安心就诊，信息透明',
            'lead' => '冷静青绿传达专业与克制。服务范围、须知与预约渠道清楚呈现；避免夸张诊疗承诺。',
            'section_title' => '就诊前请先了解',
            'section_lead' => '静态介绍页，真实预约可接电话或医院系统。',
            'blocks' => [
                [
                    'title' => '门诊服务',
                    'text' => '常见科室与服务范围说明，不含疗效承诺。',
                ],
                [
                    'title' => '就诊须知',
                    'text' => '需携带材料、时段建议与注意事项。',
                ],
                [
                    'title' => '预约方式',
                    'text' => '电话 / 线上入口并列，减少临柜排队。',
                ],
                [
                    'title' => '交通停车',
                    'text' => '公交、地铁与停车提示，方便陪同家人。',
                ],
            ],
            'stats' => [
                [
                    'value' => '工作日',
                    'label' => '常规门诊',
                ],
                [
                    'value' => '提前预约',
                    'label' => '建议',
                ],
                [
                    'value' => '无夸大宣传',
                    'label' => '内容原则',
                ],
            ],
            'cta_band' => '先读须知，再选择合适的预约渠道',
            'cta_primary' => '预约咨询',
            'cta_secondary' => '就诊须知',
        ],
    ],
];
