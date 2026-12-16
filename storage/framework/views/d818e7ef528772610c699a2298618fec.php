<?php
    $front = [
        'heading' => '请求方式不正确',
        'lead' => '该地址不支持当前 HTTP 方法。请返回上一页，从页面内链接重新打开。',
        'actions' => [
            ['label' => '返回首页', 'url' => ':home', 'style' => 'primary', 'icon' => 'home'],
            ['label' => '返回上一页', 'back' => true, 'style' => 'ghost'],
        ],
        'hint' => '收藏夹或外部链接有时指向仅接受表单提交的地址。',
    ];

    $zh = [
        'heading' => '请求方式不正确',
        'lead' => '该地址不支持当前请求方式，请返回上一页重试。',
        'actions' => [
            ['label' => '返回仪表盘', 'url' => ':admin', 'style' => 'primary', 'icon' => 'home'],
            ['label' => '返回上一页', 'back' => true, 'style' => 'ghost'],
        ],
        'hint' => '该错误常见于从收藏夹或外部链接直接访问仅支持表单提交的地址。',
    ];
?>

<?php echo $__env->make('errors.layout', ['code' => '405', 'icon' => 'ban', 'front' => $front, 'zh' => $zh], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\code\2026\jalen-filament-theme\resources\views/errors/405.blade.php ENDPATH**/ ?>