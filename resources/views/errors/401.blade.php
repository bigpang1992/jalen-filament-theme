@php
    $front = [
        'heading' => '需要登录',
        'lead' => '访问此内容需要已登录的管理员会话。本 Starter 的公开前台无需会员登录。',
        'actions' => [
            ['label' => '返回首页', 'url' => ':home', 'style' => 'primary', 'icon' => 'home'],
            ['label' => '后台登录', 'url' => ':admin-login', 'style' => 'ghost', 'icon' => 'login'],
            ['label' => '返回上一页', 'back' => true, 'style' => 'link'],
        ],
        'hint' => '后台路径由环境变量 <code>ADMIN_PATH</code> 配置，详见<a href="/docs">文档</a>。',
    ];

    $zh = [
        'heading' => '请先登录',
        'lead' => '登录状态已失效。请重新登录后台后继续操作。',
        'actions' => [
            ['label' => '前往后台登录', 'url' => ':admin-login', 'style' => 'primary', 'icon' => 'login'],
            ['label' => '前台首页', 'url' => '/', 'style' => 'ghost'],
        ],
        'hint' => '若账号已被停用或忘记密码，请联系超级管理员处理。',
    ];
@endphp

@include('errors.layout', ['code' => '401', 'icon' => 'user', 'front' => $front, 'zh' => $zh])