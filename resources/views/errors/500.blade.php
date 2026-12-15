@php
    $front = [
        'heading' => '服务器出错了',
        'lead' => '处理页面时发生意外错误，信息已记录。请稍后重试。',
        'actions' => [
            ['label' => '重试', 'retry' => true, 'style' => 'primary'],
            ['label' => '返回首页', 'url' => ':home', 'style' => 'ghost', 'icon' => 'home'],
        ],
        'hint' => '若问题持续出现，请查看 Laravel 日志，或在 <a href="/docs">文档页</a> 核对环境依赖。',
        'ref' => true,
    ];

    $zh = [
        'heading' => '服务器出错了',
        'lead' => '服务端处理请求时发生异常，错误已记录。请稍后重试；若持续出现，请联系技术负责人并提供下方参考编号。',
        'actions' => [
            ['label' => '重试', 'retry' => true, 'style' => 'primary'],
            ['label' => '返回仪表盘', 'url' => ':admin', 'style' => 'ghost', 'icon' => 'home'],
        ],
        'hint' => '本次异常不影响已保存到数据库的数据（若数据库可用）。',
        'ref' => true,
    ];
@endphp

@include('errors.layout', ['code' => '500', 'icon' => 'alert', 'front' => $front, 'zh' => $zh])