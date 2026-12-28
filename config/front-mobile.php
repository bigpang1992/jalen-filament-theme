<?php

return [
    // 关闭后所有设备都渲染电脑版。
    'enabled' => (bool) env('FRONT_MOBILE_ENABLED', true),

    'cookie' => 'jalen_front_view',

    'cookie_minutes' => 60 * 24 * 30,

    // 只识别手机；iPad 与不带 Mobile 的 Android 平板默认电脑版。
    'user_agent' => '/iPhone|iPod|Windows Phone|IEMobile|BlackBerry|BB10|Opera Mini|Opera Mobi|webOS|Android.*Mobile|Mobile.*Firefox|Mobi\b/i',

    'vary' => ['User-Agent', 'Sec-CH-UA-Mobile', 'Cookie'],
];
