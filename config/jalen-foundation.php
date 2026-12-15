<?php

return [
    // 面板 URL 相对路径（与 Filament Panel::path() 一致）
    'admin_path' => env('ADMIN_PATH', 'admin'),

    // Foundation 初始管理员口令（仅新建 admin 用户时使用）
    'admin_password' => env('JALEN_FOUNDATION_ADMIN_PASSWORD', 'admin123'),
];