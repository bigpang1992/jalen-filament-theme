@php
    $front = [
        'heading' => '暂时无法访问',
        'lead' => '站点正在维护或暂时过载，请稍后再试。',
        'actions' => [
            ['label' => '重试', 'retry' => true, 'style' => 'primary'],
            ['label' => '返回首页', 'url' => ':home', 'style' => 'ghost', 'icon' => 'home'],
        ],
        'hint' => '维护期间无需重复提交操作；恢复后可从首页重新进入。',
    ];

    $zh = [
        'heading' => '系统维护中',
        'lead' => '站点正在维护，暂时无法访问后台。请稍后再试。',
        'actions' => [
            ['label' => '重试', 'retry' => true, 'style' => 'primary'],
            ['label' => '返回仪表盘', 'url' => ':admin', 'style' => 'ghost', 'icon' => 'home'],
        ],
        'hint' => '维护期间数据安全，无需重复提交操作。',
    ];
@endphp

@include('errors.layout', ['code' => '503', 'icon' => 'tools', 'front' => $front, 'zh' => $zh])