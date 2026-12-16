<?php

/**
 * 从 storage/app/front_templates_zh.json + scripts/data/front_templates_{locale}.php
 * 生成 lang/{locale}/front_templates.php
 *
 * 用法：php scripts/dump-front-templates.php && php scripts/build-front-template-langs.php
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$zhPath = $root.'/storage/app/front_templates_zh.json';
$zh = json_decode((string) file_get_contents($zhPath), true);
if (! is_array($zh)) {
    fwrite(STDERR, "Missing zh dump. Run scripts/dump-front-templates.php first.\n");
    exit(1);
}

$locales = ['en', 'es', 'fr', 'de', 'ar'];

foreach ($locales as $locale) {
    $dataPath = $root.'/scripts/data/front_templates_'.$locale.'.php';
    if (! is_file($dataPath)) {
        fwrite(STDERR, "Missing {$dataPath}\n");
        exit(1);
    }

    /** @var array<string, mixed> $overlay */
    $overlay = require $dataPath;

    $merged = [];
    foreach ($zh as $slug => $base) {
        $over = $overlay[$slug] ?? null;
        if (! is_array($over)) {
            fwrite(STDERR, "[{$locale}] missing slug {$slug}\n");
            exit(1);
        }
        $merged[$slug] = array_replace_recursive($base, $over);
        // brand names often stay; ensure overlay preview brand if set
        if (isset($over['preview']['brand'])) {
            $merged[$slug]['preview']['brand'] = $over['preview']['brand'];
        }
    }

    $export = var_export($merged, true);
    $php = "<?php\n\nreturn {$export};\n";
    $out = $root.'/lang/'.$locale.'/front_templates.php';
    if (! is_dir(dirname($out))) {
        mkdir(dirname($out), 0777, true);
    }
    file_put_contents($out, $php);
    echo "wrote {$out} (".strlen($php)." bytes)\n";
}

echo "done\n";
