<?php

/**
 * 站点类型 / 业务模块 / 前台皮肤。
 * 运行时以 jalen_site_runtime 为准，未写入时回退本配置与 .env。
 */
return [
    // starter | official | landing；后续可扩 shop / forum / crm / erp
    'kind' => env('JALEN_SITE_KIND', 'starter'),

    // 当前前台皮肤 slug；空表示不套行业皮肤
    'skin' => env('JALEN_FRONT_SKIN', ''),

    'kinds' => [
        'starter' => [
            'label' => '演示底座',
            'modules' => ['shop', 'hr', 'projects', 'blog'],
        ],
        'official' => [
            'label' => '官网',
            'modules' => ['cms'],
        ],
        'landing' => [
            'label' => '落地页',
            'modules' => ['cms', 'landing'],
        ],
        // 预留：本次不实现业务，仅占位方便后续扩展
        'shop' => [
            'label' => '电商',
            'modules' => ['shop'],
            'reserved' => true,
        ],
        'forum' => [
            'label' => '论坛',
            'modules' => [],
            'reserved' => true,
        ],
        'crm' => [
            'label' => 'CRM',
            'modules' => [],
            'reserved' => true,
        ],
        'erp' => [
            'label' => 'ERP',
            'modules' => [],
            'reserved' => true,
        ],
    ],

    'modules' => [
        'cms' => [
            'label' => '内容 / 官网',
            'permission' => ['label' => 'admin.group.cms', 'order' => 180],
        ],
        'landing' => [
            'label' => '落地页',
            'permission' => ['label' => 'admin.group.landing', 'order' => 190],
        ],
        'shop' => [
            'label' => '商店演示',
            'demo' => true,
            'permission' => ['label' => 'admin.group.shop', 'order' => 200],
        ],
        'hr' => [
            'label' => '人力资源演示',
            'demo' => true,
            'permission' => ['label' => 'admin.group.hr', 'order' => 210],
        ],
        'projects' => [
            'label' => '项目演示',
            'demo' => true,
            'permission' => ['label' => 'admin.group.projects', 'order' => 220],
        ],
        'blog' => [
            'label' => '博客演示',
            'demo' => true,
            'permission' => ['label' => 'admin.group.blog', 'order' => 230],
        ],
    ],
];
