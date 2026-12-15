@php
    $front = [
        'heading' => '没有访问权限',
        'lead' => '当前无法查看此页面。若你认为这是误判，请返回首页或通过文档了解后台入口。',
        'actions' => [
            ['label' => '返回首页', 'url' => ':home', 'style' => 'primary', 'icon' => 'home'],
            ['label' => '返回上一页', 'back' => true, 'style' => 'ghost'],
        ],
        'hint' => '公开前台页面默认无需登录；管理功能请通过配置的后台路径访问。',
    ];

    $zh = [
        'heading' => '没有访问权限',
        'lead' => '当前账号无权访问该后台资源。请联系超级管理员分配角色，或返回仪表盘继续操作。',
        'actions' => [
            ['label' => '返回仪表盘', 'url' => ':admin', 'style' => 'primary', 'icon' => 'home'],
            ['label' => '返回上一页', 'back' => true, 'style' => 'ghost'],
        ],
        'hint' => '权限按角色分配。若刚调整过角色，请重新登录后再试。',
    ];
@endphp

@include('errors.layout', ['code' => '403', 'icon' => 'lock', 'front' => $front, 'zh' => $zh])