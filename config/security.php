<?php

return [

    /*
    |--------------------------------------------------------------------------
    | 后台访问控制
    |--------------------------------------------------------------------------
    |
    | allowed_ips：允许访问后台及相关 Livewire 请求的 IP/CIDR，留空不限制。
    | 非白名单一律 404，不暴露「路径存在但被拒」。
    | 后台路径本身取自 config('jalen-foundation.admin_path')（ADMIN_PATH）。
    |
    */

    'admin' => [
        'allowed_ips' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('ADMIN_ALLOWED_IPS', ''))
        ))),
    ],

    /*
    |--------------------------------------------------------------------------
    | 限流阈值
    |--------------------------------------------------------------------------
    */

    'limits' => [
        // authenticate() 内 IP+用户名 组合计数（5 分钟衰减）
        'login' => (int) env('SECURITY_LIMIT_LOGIN', 6),
        // RateLimiter::for('admin-login') 双维度（每分钟）
        'admin_login_ip_per_minute' => (int) env('SECURITY_LIMIT_ADMIN_LOGIN_IP', 5),
        'admin_login_user_per_minute' => (int) env('SECURITY_LIMIT_ADMIN_LOGIN_USER', 10),
        // 命名限流器（宿主路由按需 ->middleware('throttle:login|upload|api-read')）
        'login_per_minute' => (int) env('SECURITY_LIMIT_LOGIN_PER_MINUTE', 10),
        'upload_per_minute' => (int) env('SECURITY_LIMIT_UPLOAD_PER_MINUTE', 30),
        'api_read_per_minute' => (int) env('SECURITY_LIMIT_API_READ_PER_MINUTE', 180),
    ],

    /*
    |--------------------------------------------------------------------------
    | HTML 白名单（HtmlSanitizer）
    |--------------------------------------------------------------------------
    */

    'html' => [
        'allowed_tags' => [
            'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'ul', 'ol', 'li',
            'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'a', 'img', 'hr',
            'table', 'thead', 'tbody', 'tr', 'th', 'td', 'figure', 'figcaption',
            'span', 'div',
        ],
        'allowed_attributes' => [
            'a' => ['href', 'title', 'target', 'rel'],
            'img' => ['src', 'alt', 'title', 'width', 'height', 'loading'],
            'td' => ['colspan', 'rowspan', 'style', 'class', 'width', 'height', 'align', 'bgcolor', 'valign'],
            'th' => ['colspan', 'rowspan', 'style', 'class', 'width', 'height', 'align', 'bgcolor', 'valign'],
            'tr' => ['style', 'class', 'align', 'bgcolor', 'valign'],
            'table' => ['style', 'class', 'width', 'border', 'cellpadding', 'cellspacing', 'align', 'bgcolor'],
            'thead' => ['style', 'class'],
            'tbody' => ['style', 'class'],
            'span' => ['class', 'style'],
            'div' => ['class', 'style'],
            'p' => ['class', 'style'],
            'li' => ['class', 'style'],
            'ul' => ['class', 'style'],
            'ol' => ['class', 'style'],
            'strong' => ['style'],
            'b' => ['style'],
            'em' => ['style'],
            'h2' => ['style', 'class'],
            'h3' => ['style', 'class'],
            'h4' => ['style', 'class'],
        ],
        'allowed_styles' => [
            'color', 'background-color',
            'font-family', 'font-weight', 'font-style', 'font-size',
            'text-decoration', 'text-align', 'letter-spacing',
            'border', 'border-top', 'border-right', 'border-bottom', 'border-left',
            'border-color', 'border-width', 'border-style', 'border-collapse', 'border-spacing',
            'width', 'max-width', 'min-width',
            'padding', 'padding-top', 'padding-right', 'padding-bottom', 'padding-left',
            'margin', 'margin-top', 'margin-right', 'margin-bottom', 'margin-left',
            'vertical-align', 'white-space', 'line-height',
        ],
        'allowed_schemes' => ['http', 'https', 'mailto', 'tel'],
    ],

    /*
    |--------------------------------------------------------------------------
    | 安全响应头
    |--------------------------------------------------------------------------
    */

    'headers' => [
        'enabled' => (bool) env('SECURITY_HEADERS_ENABLED', true),
        'hsts' => (bool) env('SECURITY_HSTS_ENABLED', false),
        'hsts_max_age' => 31536000,
        'csp' => env('SECURITY_CSP', implode('; ', [
            "default-src 'self'",
            "img-src 'self' data: https: blob:",
            "style-src 'self' 'unsafe-inline'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval'",
            "worker-src 'self' blob:",
            "font-src 'self' data:",
            "connect-src 'self'",
            "frame-ancestors 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
        ])),
    ],

    /*
    |--------------------------------------------------------------------------
    | 全局中间件（由宿主 bootstrap/app.php 引用包内类）
    |--------------------------------------------------------------------------
    */

    'middleware' => [
        'security_headers' => (bool) env('SECURITY_HEADERS_ENABLED', true),
        'guard_admin_access' => true,
        'block_suspicious_requests' => (bool) env('SECURITY_BLOCK_SUSPICIOUS', true),
    ],

];