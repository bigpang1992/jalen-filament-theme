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

    // 前台会员模型（后台「会员」Resource）；接入方可改为自己的 User 类
    'front_user_model' => env('JALEN_FRONT_USER_MODEL', \App\Models\User::class),
];
