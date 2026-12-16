<?php

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$ref = new ReflectionClass(App\Support\FrontTemplates::class);
$m = $ref->getMethod('definitions');
$m->setAccessible(true);
/** @var list<array<string, mixed>> $defs */
$defs = $m->invoke(null);

$out = [];
foreach ($defs as $row) {
    $slug = (string) $row['slug'];
    $out[$slug] = [
        'industry' => $row['industry'],
        'style' => $row['style'],
        'title' => $row['title'],
        'summary' => $row['summary'],
        'tags' => $row['tags'],
        'preview' => $row['preview'] ?? [],
    ];
}

$path = __DIR__.'/../storage/app/front_templates_zh.json';
file_put_contents($path, json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
echo 'slugs='.count($out).' bytes='.filesize($path).PHP_EOL;
