<?php

/**
 * 不启动 Laravel，避免 boot 时 EnsuresPublicAssets::sync() 先把 public 补齐。
 *
 * 用法：php scripts/check-jalen-assets.php
 * 退出码：0 一致，1 有缺失或内容不一致。
 */

$root = dirname(__DIR__);

require $root.'/packages/jalen-filament-theme/src/Support/EnsuresPublicAssets.php';

$issues = Jalen\FilamentTheme\Support\EnsuresPublicAssets::mismatches(
    $root.'/packages/jalen-filament-theme/resources',
    $root.'/public',
);

if ($issues === []) {
    fwrite(STDOUT, "静态资源与 public 一致。\n");
    exit(0);
}

foreach ($issues as $issue) {
    fwrite(STDERR, $issue."\n");
}

fwrite(STDERR, '共 '.count($issues)." 处不一致。\n");
exit(1);
