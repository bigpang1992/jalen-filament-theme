<?php

use Jalen\FilamentTheme\Foundation\Support\AdminCredentials;

return [
    // 面板 URL 相对路径（与 Filament Panel::path() 一致）
    // 默认非 /admin，降低被批量扫描命中概率；上线可再改
    'admin_path' => env('ADMIN_PATH', 'j7p3w8'),

    // 开箱管理员用户名（仅新建账号时使用）
    'admin_username' => env('JALEN_FOUNDATION_ADMIN_USERNAME', AdminCredentials::USERNAME),

    // 开箱管理员口令（仅新建账号时使用；勿与业务项目初始口令相同）
    'admin_password' => env('JALEN_FOUNDATION_ADMIN_PASSWORD', AdminCredentials::INITIAL_PASSWORD),

    // 前台会员模型（后台「会员」Resource）；留空回退 config('auth.providers.users.model')，都不存在则不注册该 Resource
    'front_user_model' => env('JALEN_FRONT_USER_MODEL'),

    // 业务模块权限点：key => ['label' => 文案或翻译键, 'order' => 排序基数, 'actions' => [...]]
    // 生成 slug：{key}.view / create / update / delete；改完 php artisan migrate 或后台「同步基线」
    'permission_modules' => [],

    // 视为「演示值」的 APP_KEY（jalen:doctor 检查；production 下命中则拒绝 Web 请求）
    'demo_app_keys' => [],

    // 启动时把包内 CSS/JS 同步到 public/。null = 非 production 时开启；生产走 vendor:publish --tag=jalen-assets
    'auto_sync_assets' => env('JALEN_AUTO_SYNC_ASSETS'),

    // 管理员 TOTP 两步验证（Filament 内置 App Authentication，含恢复码）
    'mfa' => [
        'enabled' => (bool) env('ADMIN_MFA_ENABLED', true),
        'required' => (bool) env('ADMIN_MFA_REQUIRED', false),
    ],

    // 宿主可挂 callable(DoctorCommand, string $level): void，包本身不引用 App\Support
    'doctor_append' => null,
];
