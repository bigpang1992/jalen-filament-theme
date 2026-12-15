@php
    $retryAfter = 30;
    $exception = $exception ?? null;

    if ($exception && method_exists($exception, 'getHeaders')) {
        $headers = $exception->getHeaders();
        if (isset($headers['Retry-After']) && is_numeric($headers['Retry-After'])) {
            $retryAfter = max(5, min(300, (int) $headers['Retry-After']));
        }
    }

    $cooldown = [
        'cooldown' => $retryAfter,
        'cooldown_text' => '请在 :seconds 秒后重试。',
        'cooldown_ready' => '现在可以重试了。',
    ];

    $front = array_merge([
        'heading' => '请求过于频繁',
        'lead' => '短时间内请求次数过多，请稍候再试。限制会在冷却结束后自动解除。',
        'actions' => [
            ['label' => '重试', 'retry' => true, 'style' => 'primary'],
            ['label' => '返回首页', 'url' => ':home', 'style' => 'ghost', 'icon' => 'home'],
        ],
        'hint' => '请勿连续刷新或使用脚本高频访问，以免触发更长的冷却时间。',
    ], $cooldown);

    $zh = array_merge([
        'heading' => '请求过于频繁',
        'lead' => '操作频率超出限制，请稍候再试。限制会在冷却期结束后自动解除。',
        'actions' => [
            ['label' => '重试', 'retry' => true, 'style' => 'primary'],
            ['label' => '返回仪表盘', 'url' => ':admin', 'style' => 'ghost', 'icon' => 'home'],
        ],
        'hint' => '请勿使用脚本或连续刷新，以免触发更长的冷却时间。',
    ], $cooldown);
@endphp

@include('errors.layout', ['code' => '429', 'icon' => 'hourglass', 'front' => $front, 'zh' => $zh])