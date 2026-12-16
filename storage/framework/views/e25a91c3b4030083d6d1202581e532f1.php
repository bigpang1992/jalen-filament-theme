<?php
    $front = [
        'heading' => '页面已过期',
        'lead' => '表单安全令牌已失效，通常是因为页面停留时间过长。请返回后刷新并重新提交。',
        'actions' => [
            ['label' => '返回上一页', 'back' => true, 'style' => 'primary'],
            ['label' => '返回首页', 'url' => ':home', 'style' => 'ghost', 'icon' => 'home'],
        ],
        'hint' => '若正在填写表单，可先在浏览器中复制内容，刷新页面后再提交。',
    ];

    $zh = [
        'heading' => '页面已过期',
        'lead' => '表单安全令牌已失效，通常是因为页面停留时间过长。请返回上一页刷新后重新提交。',
        'actions' => [
            ['label' => '返回上一页', 'back' => true, 'style' => 'primary'],
            ['label' => '返回仪表盘', 'url' => ':admin', 'style' => 'ghost', 'icon' => 'home'],
        ],
        'hint' => '若正在编辑内容，可先在浏览器历史中复制文本，再重新提交。',
    ];
?>

<?php echo $__env->make('errors.layout', ['code' => '419', 'icon' => 'clock', 'front' => $front, 'zh' => $zh], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\code\2026\jalen-filament-theme\resources\views/errors/419.blade.php ENDPATH**/ ?>