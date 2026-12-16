<?php

return [
    // 仅默认值；密钥在后台「AI 设置」入库，勿写入演示 .env
    'defaults' => [
        'provider' => 'deepseek',
        'base_url' => 'https://api.deepseek.com/v1',
        'model' => 'deepseek-chat',
        'timeout' => 60,
        'tone' => 'professional',
        'default_locale' => 'zh_CN',
    ],

    // 每管理员每分钟调用上限
    'rate_limit_per_minute' => 20,

    /*
    | 厂商预设覆盖（可选）。留空则用 AiProviderCatalog::builtIn()。
    | driver: openai_compatible | anthropic
    |
    | 'providers' => [
    |     'my-gateway' => [
    |         'label' => '内网网关',
    |         'driver' => 'openai_compatible',
    |         'base_url' => 'https://llm.example.com/v1',
    |         'models' => ['gpt-4o-mini'],
    |         'default_model' => 'gpt-4o-mini',
    |     ],
    | ],
    */
    'providers' => [],
];
