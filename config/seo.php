<?php

return [

    /*
    |--------------------------------------------------------------------------
    | 多语言域名映射（可选）
    |--------------------------------------------------------------------------
    |
    | 留空时 hreflang 指向当前域名；按语言拆分域名后，填写
    | 'en' => 'https://www.example.com'（无尾斜杠）。
    |
    */
    'locale_domains' => [
        // 'en' => 'https://www.example.com',
        // 'zh_CN' => 'https://cn.example.com',
    ],

    /*
    |--------------------------------------------------------------------------
    | 查询参数级 noindex
    |--------------------------------------------------------------------------
    |
    | 带这些查询参数的页面视为排序/筛选副本，统一输出 noindex, nofollow。
    | page 分页由 FrontSeo::isPaged() 单独控制。
    |
    */
    'noindex_query_keys' => [
        'sort',
        'sort_by',
        'order',
        'order_by',
        'filter',
        'price_min',
        'price_max',
        'q',
        'topic',
        'keyword',
    ],

    'robots_noindex' => 'noindex, nofollow',

    /*
    |--------------------------------------------------------------------------
    | sitemap.xml 默认更新频率
    |--------------------------------------------------------------------------
    */
    'sitemap' => [
        'changefreq' => [
            'home' => 'daily',
            'listing' => 'weekly',
            'brand' => 'weekly',
            'series' => 'weekly',
            'product' => 'weekly',
            'article_index' => 'daily',
            'article' => 'monthly',
            'page' => 'monthly',
            'faq' => 'yearly',
            'legal' => 'yearly',
        ],
    ],
];
