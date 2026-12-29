<?php

declare(strict_types=1);

return [
    [
        'slug' => 'restaurant-warm',
        'industry' => '餐饮',
        'style' => '温暖',
        'title' => '餐饮门店 · 温暖',
        'summary' => '暖色到店信息与推荐菜，适合家庭餐厅。',
        'tags' => [
            '门店',
            '菜单',
            '到店',
        ],
        'layout' => 'services',
        'tone' => 'warm',
        'preview' => [
            'brand' => '邻里小馆',
            'visual' => 'menu',
            'nav' => [
                '今日推荐',
                '菜单',
                '订位',
                '地址',
            ],
            'kicker' => '家庭餐厅 · 暖色到店',
            'headline' => '今日推荐，欢迎到店',
            'lead' => '风味、时段与地址一眼清楚。暖色调适合家庭聚餐与周末到店，少促销贴纸，多真实氛围。',
            'section_title' => '本店亮点',
            'section_lead' => '招牌、午市与包间——到店前先心里有数。',
            'blocks' => [
                [
                    'title' => '招牌菜',
                    'text' => '店内人气必点，季节换菜会在首页更新。',
                ],
                [
                    'title' => '午市套餐',
                    'text' => '工作日 11:30–13:30，快速用餐不耽误开会。',
                ],
                [
                    'title' => '包间预订',
                    'text' => '电话或表单预约，周末请提前一天。',
                ],
            ],
            'flow' => [
                '看推荐',
                '订位',
                '到店',
            ],
            'flow_title' => '到店三步',
            'stats' => [
                [
                    'value' => '12 年',
                    'label' => '老店',
                ],
                [
                    'value' => '18:00',
                    'label' => '晚餐高峰',
                ],
                [
                    'value' => '地铁 5 分',
                    'label' => '步行',
                ],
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
        'tags' => [
            '夜色',
            '精致',
            '预订',
        ],
        'layout' => 'hero',
        'tone' => 'dark',
        'preview' => [
            'brand' => 'Afterglow Bar',
            'visual' => 'night',
            'nav' => [
                '酒单',
                '小食',
                '预订',
                '活动',
            ],
            'kicker' => '夜色酒吧 · 精酿与特调',
            'headline' => '夜晚，从一张好桌开始',
            'lead' => '氛围优先：暗色精致排版突出营业时段与预订入口，适合酒吧、夜宵与精酿小店。',
            'section_title' => '今晚可以这样过',
            'blocks' => [
                [
                    'title' => '吧台精选',
                    'text' => '季节特调每周轮换，店员可推荐搭配。',
                ],
                [
                    'title' => '小食拼盘',
                    'text' => '分享友好，适合两人到四人的轻松局。',
                ],
                [
                    'title' => '预订桌位',
                    'text' => '周五周六高峰请提前，散座也可排队。',
                ],
            ],
            'stats' => [
                [
                    'value' => '17:00',
                    'label' => '开门',
                ],
                [
                    'value' => '02:00',
                    'label' => '打烊',
                ],
                [
                    'value' => '预约优先',
                    'label' => '周末',
                ],
            ],
            'cta_band' => '预订今晚，留一张靠窗或吧台的位置',
            'cta_primary' => '预订今晚',
            'cta_secondary' => '酒单概览',
        ],
    ],
];
