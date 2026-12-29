<?php

/**
 * 站点类型 / 业务模块 / 前台皮肤。
 * 运行时以 jalen_site_runtime 为准，未写入时回退本配置与 .env。
 */
return [
    // starter | official | landing | shop | forum_shop；后续可扩 forum / crm / erp
    'kind' => env('JALEN_SITE_KIND', 'starter'),

    // 当前前台皮肤 slug；空表示不套行业皮肤
    'skin' => env('JALEN_FRONT_SKIN', ''),

    // auto：local 用试用重置表单，其它环境发一次性邮件链接。demo / email 强制。
    'shop_password_reset' => env('SHOP_PASSWORD_RESET', 'auto'),

    // 演示模块（商店 / 人力资源 / 项目 / 博客）总闸。须走 config，避免 config:cache 后 env() 失效。
    'demo_modules' => (bool) env('JALEN_DEMO_MODULES', true),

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
        'shop' => [
            'label' => '电商',
            'modules' => ['shop'],
            'storefront' => true,
        ],
        'forum_shop' => [
            'label' => '论坛商城',
            'modules' => ['forum', 'shop'],
            'storefront' => true,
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
        'cms_inquiries' => [
            'label' => '官网留言',
            'when' => 'cms',
            'permission' => ['label' => 'admin.group.cms_inquiries', 'order' => 185],
        ],
        'ai_cs' => [
            'label' => '智能客服',
            'permission' => ['label' => 'admin.group.ai_cs', 'order' => 170],
        ],
        'landing' => [
            'label' => '落地页',
            'permission' => ['label' => 'admin.group.landing', 'order' => 190],
        ],
        'landing_leads' => [
            'label' => '落地页线索',
            'when' => 'landing',
            'permission' => ['label' => 'admin.group.landing_leads', 'order' => 195],
        ],
        'forum' => [
            'label' => '论坛',
            'permission' => ['label' => 'admin.group.forum', 'order' => 198],
        ],
        'shop' => [
            'label' => '商店',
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
