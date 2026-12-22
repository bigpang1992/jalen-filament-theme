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

    // Base URL SSRF 防护；null = production 严格（只许 https、拒绝内网/保留 IP），其它环境放开便于本地 Ollama
    'require_https' => env('JALEN_AI_REQUIRE_HTTPS'),
    'allow_private_hosts' => env('JALEN_AI_ALLOW_PRIVATE_HOSTS'),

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

    // 后台 AI 默认语言选项。宿主可覆盖为前台语言目录；包不引用 App\Support。
    'locale_options' => [
        'zh_CN' => '简体中文',
        'en' => 'English',
    ],
];
