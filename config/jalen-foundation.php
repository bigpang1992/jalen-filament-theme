<?php

use Jalen\FilamentTheme\Foundation\Support\AdminCredentials;

// jalen:demo:strip 删掉演示代码后目录不在，自动视为关闭
$demoModules = (bool) env('JALEN_DEMO_MODULES', true)
    && env('JALEN_SITE_KIND', 'starter') === 'starter'
    && (is_dir(dirname(__DIR__).'/app/Filament/Resources/Blog') || is_dir(dirname(__DIR__).'/app/Filament/Resources/HR'));

return [
    // 面板 URL 相对路径（与 Filament Panel::path() 一致）
    // 默认非 /admin，降低被批量扫描命中概率；上线可再改
    'admin_path' => env('ADMIN_PATH', 'j7p3w8'),

    // 开箱管理员用户名（仅新建账号时使用）
    'admin_username' => env('JALEN_FOUNDATION_ADMIN_USERNAME', AdminCredentials::USERNAME),

    // 开箱管理员口令（仅新建账号时使用；勿与业务项目初始口令相同）
    'admin_password' => env('JALEN_FOUNDATION_ADMIN_PASSWORD', AdminCredentials::INITIAL_PASSWORD),

    // 前台会员模型（后台「会员」Resource）；留空回退 auth.providers.users.model
    'front_user_model' => env('JALEN_FRONT_USER_MODEL'),

    // 演示模块（商店 / 人力资源 / 项目 / 博客）总开关；关闭后 Resource 与仪表盘不注册、权限点不同步
    // 改完需 php artisan optimize:clear（若跑过 filament:optimize 也要清）
    'demo_modules' => $demoModules,

    // 本项目业务模块权限点（包内只保留 RBAC / 系统页基线）
    'permission_modules' => $demoModules ? [
        'shop' => ['label' => 'admin.group.shop', 'order' => 200],
        'hr' => ['label' => 'admin.group.hr', 'order' => 210],
        'projects' => ['label' => 'admin.group.projects', 'order' => 220],
        'blog' => ['label' => 'admin.group.blog', 'order' => 230],
    ] : [],

    // 已入库演示 .env 的 APP_KEY：jalen:doctor 报错；APP_ENV=production 时命中会拒绝 Web 请求
    'demo_app_keys' => [
        'base64:bHZ8zG76zfwM9HPmUKpjzmUmZdZ0ny9CNtb5b6s74W8=',
    ],

    // 启动时把包内 CSS/JS 同步到 public/；留空 = 非 production 开启
    'auto_sync_assets' => env('JALEN_AUTO_SYNC_ASSETS'),

    // 管理员 TOTP 两步验证：资料页自助绑定；required=true 时未绑定的管理员登录后被强制先绑定
    'mfa' => [
        'enabled' => (bool) env('ADMIN_MFA_ENABLED', true),
        'required' => (bool) env('ADMIN_MFA_REQUIRED', false),
    ],

    // 宿主可挂 callable(DoctorCommand, string $level): void，包本身不引用 App\Support
    'doctor_append' => null,
];
