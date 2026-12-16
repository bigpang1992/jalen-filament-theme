<?php
    $front = [
        'heading' => '页面不存在',
        'lead' => '你访问的地址有误、页面已移除或从未存在。请检查链接，或从首页继续浏览。',
        'actions' => [
            ['label' => '返回首页', 'url' => ':home', 'style' => 'primary', 'icon' => 'home'],
            ['label' => '查看文档', 'url' => '/docs', 'style' => 'ghost'],
            ['label' => '返回上一页', 'back' => true, 'style' => 'link'],
        ],
        'hint' => '本地开发时，可查看 <a href="/docs">文档入口</a> 确认路由与后台路径配置。',
    ];

    $zh = [
        'heading' => '页面不存在',
        'lead' => '你访问的后台页面已不存在，或地址有误。请从侧边菜单重新进入，或返回仪表盘继续操作。',
        'actions' => [
            ['label' => '返回仪表盘', 'url' => ':admin', 'style' => 'primary', 'icon' => 'home'],
            ['label' => '前台首页', 'url' => '/', 'style' => 'ghost'],
            ['label' => '返回上一页', 'back' => true, 'style' => 'link'],
        ],
        'hint' => '若链接来自收藏夹，可能已在版本升级中调整路径。',
    ];
?>

<?php echo $__env->make('errors.layout', ['code' => '404', 'icon' => 'search', 'front' => $front, 'zh' => $zh], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\code\2026\jalen-filament-theme\resources\views/errors/404.blade.php ENDPATH**/ ?>