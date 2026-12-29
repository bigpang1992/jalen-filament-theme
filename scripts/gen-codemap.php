<?php

declare(strict_types=1);

/**
 * 生成式代码地图（AI 开发用：查位置只需读 INDEX + 1 张模块图，减少盲搜）。
 *
 * 产物：docs/ai/INDEX.md 与 docs/ai/map-*.md（请勿手改）。
 * 用法：
 *   composer codemap
 *   php scripts/gen-codemap.php --check
 */
$root = dirname(__DIR__);
$checkOnly = in_array('--check', $argv, true);
$outDir = $root.'/docs/ai';

$maps = [
    'map-support.md' => buildPhpDirMap($root, 'app/Support', 'Support 业务服务（按子目录）', true),
    'map-filament.md' => buildFilamentMap($root),
    'map-http-models.md' => buildMultiMap($root, '控制器、中间件与模型', [
        'app/Http/Controllers' => '控制器',
        'app/Http/Middleware' => '中间件',
        'app/Models' => 'Eloquent 模型',
        'app/Console' => 'Artisan 命令',
    ]),
    'map-package.md' => buildPhpDirMap($root, 'packages/jalen-filament-theme/src', '主题与 Foundation 包（通用能力）', true),
    'map-routes.md' => buildRoutesMap($root),
    'map-front-views.md' => buildFrontViewsMap($root),
    'map-config-lang.md' => buildConfigLangMap($root),
];

$maps['INDEX.md'] = buildIndex($root, $maps);

if ($checkOnly) {
    $stale = [];
    foreach ($maps as $name => $content) {
        $abs = $outDir.'/'.$name;
        if (! is_file($abs) || (string) file_get_contents($abs) !== $content) {
            $stale[] = $name;
        }
    }
    if ($stale === []) {
        echo 'OK codemap — '.count($maps)." files in sync\n";
        exit(0);
    }
    fwrite(STDERR, 'OUT OF SYNC: '.implode(', ', $stale)."\nRun: composer codemap\n");
    exit(1);
}

if (! is_dir($outDir) && ! mkdir($outDir, 0777, true) && ! is_dir($outDir)) {
    fwrite(STDERR, "无法创建 docs/ai\n");
    exit(1);
}

$written = 0;
foreach ($maps as $name => $content) {
    $abs = $outDir.'/'.$name;
    if (is_file($abs) && (string) file_get_contents($abs) === $content) {
        continue;
    }
    file_put_contents($abs, $content);
    $written++;
}

echo 'Generated '.count($maps)." files under docs/ai/ (updated {$written})\n";

/** @param array<string, string> $maps */
function buildIndex(string $root, array $maps): string
{
    $lines = [
        '<!-- 由 scripts/gen-codemap.php 生成，勿手改；更新：composer codemap -->',
        '',
        '# 代码地图索引（先读本文件，再按需读 1 张分图）',
        '',
        '| 地图 | 大小 | 涵盖 |',
        '|---|---|---|',
    ];

    $desc = [
        'map-support.md' => '`app/Support/` 全部服务、子域（AiCs / Forum / Shop / FrontPage / Mobile / Templates）',
        'map-filament.md' => '`app/Filament/` 后台 Resource / Page / Widget / Support',
        'map-http-models.md' => '控制器、中间件、Eloquent 模型、Artisan 命令',
        'map-package.md' => '`packages/jalen-filament-theme/src/` 通用主题与 Foundation 包',
        'map-routes.md' => '`routes/*.php` 路由文件与数量',
        'map-front-views.md' => '`resources/views/front/` 电脑版与移动端对应清单',
        'map-config-lang.md' => '`config/` 配置键、`lang/` 多语言文件、`tests/` 测试入口',
    ];

    foreach ($desc as $file => $text) {
        $kb = sprintf('%.1f KB', strlen($maps[$file] ?? '') / 1024);
        $lines[] = "| [`{$file}`]({$file}) | {$kb} | {$text} |";
    }

    $lines[] = '';
    $lines[] = '## 其它入口';
    $lines[] = '';
    $lines[] = '- 范例清单：[`RECIPES.md`](RECIPES.md)（加前台页 / 后台 Resource / 设置项 / 多语言 / Support / 模板）';
    $lines[] = '- 需求关键词 → 文件：`.cursor/rules/change-map.mdc`';
    $lines[] = '- 规则总表：`.cursor/rules/00-core.mdc`';
    $lines[] = '- 操作手册（分章）：`docs/developer.md` → `docs/dev/*.md`';
    $lines[] = '';
    $lines[] = '## 禁止整读的大数据文件（标 DATA）';
    $lines[] = '';
    $lines[] = '修改前请先用 `rg -n` 定位键或行号，再用行范围读取：';
    $lines[] = '';
    foreach (findBigDataFiles($root) as [$rel, $lc]) {
        $lines[] = "- `{$rel}` ({$lc} 行)";
    }

    return implode("\n", $lines)."\n";
}

/** @return list<array{string, int}> */
function findBigDataFiles(string $root): array
{
    $out = [];
    foreach (['app/Support', 'packages/jalen-filament-theme/src'] as $dir) {
        foreach (listPhpFiles($root, $dir) as $rel) {
            if (! isDataLike($rel)) {
                continue;
            }
            $lc = countLines($root.'/'.$rel);
            if ($lc >= 250) {
                $out[] = [$rel, $lc];
            }
        }
    }
    usort($out, static fn (array $a, array $b): int => $b[1] <=> $a[1]);

    return array_slice($out, 0, 12);
}

function buildPhpDirMap(string $root, string $relDir, string $title, bool $groupBySubdir): string
{
    $files = listPhpFiles($root, $relDir);
    $groups = [];
    foreach ($files as $rel) {
        $sub = substr($rel, strlen($relDir) + 1);
        $pos = strpos($sub, '/');
        $group = $groupBySubdir && $pos !== false ? substr($sub, 0, $pos) : '(root)';
        $groups[$group][] = $rel;
    }
    ksort($groups);

    $lines = [
        '<!-- 由 scripts/gen-codemap.php 生成，勿手改；更新：composer codemap -->',
        '',
        "# {$title}",
        '',
        '共 '.count($files).' 个 PHP 文件。格式：`相对路径 | 行数 | 简注`（`DATA` 表示大文件勿整读）。',
        '',
    ];

    foreach ($groups as $group => $items) {
        $lines[] = "## {$group} (".count($items).')';
        $lines[] = '';
        foreach ($items as $rel) {
            $abs = $root.'/'.$rel;
            $lc = countLines($abs);
            $note = extractSummary($abs);
            $tag = ($lc >= 250 && isDataLike($rel)) ? '[DATA] ' : ($lc > 600 ? '[BIG] ' : '');
            $short = substr($rel, strlen($relDir) + 1);
            $suffix = ($tag !== '' || $note !== '') ? ' | '.$tag.$note : '';
            $lines[] = "- `{$short}` ({$lc}){$suffix}";
        }
        $lines[] = '';
    }

    return implode("\n", $lines)."\n";
}

/** @param array<string, string> $dirs */
function buildMultiMap(string $root, string $title, array $dirs): string
{
    $lines = [
        '<!-- 由 scripts/gen-codemap.php 生成，勿手改；更新：composer codemap -->',
        '',
        "# {$title}",
        '',
    ];

    foreach ($dirs as $relDir => $label) {
        $files = listPhpFiles($root, $relDir);
        $lines[] = "## {$label} `{$relDir}/` (".count($files).')';
        $lines[] = '';
        $grouped = [];
        foreach ($files as $rel) {
            $sub = substr($rel, strlen($relDir) + 1);
            $pos = strpos($sub, '/');
            $g = $pos !== false ? substr($sub, 0, $pos) : '(root)';
            $grouped[$g][] = $sub;
        }
        ksort($grouped);
        foreach ($grouped as $g => $subs) {
            $names = array_map(static fn (string $s): string => basename($s, '.php'), $subs);
            $prefix = $g === '(root)' ? '' : $g.': ';
            $lines[] = "- **{$prefix}**".implode(', ', $names);
        }
        $lines[] = '';
    }

    return implode("\n", $lines)."\n";
}

function buildRoutesMap(string $root): string
{
    $lines = [
        '<!-- 由 scripts/gen-codemap.php 生成，勿手改；更新：composer codemap -->',
        '',
        '# 路由清单（动态全量请跑 `php artisan route:list --path=...`）',
        '',
        '| 文件 | 行数 | 路由数(约) | 命名空间前缀 |',
        '|---|---|---|---|',
    ];

    foreach (listPhpFiles($root, 'routes') as $rel) {
        $raw = (string) file_get_contents($root.'/'.$rel);
        $lc = countLines($root.'/'.$rel);
        $cnt = preg_match_all('/Route::(get|post|put|patch|delete|any|view|redirect)\s*\(/', $raw);
        $names = [];
        if (preg_match_all("/->name\(\s*['\"]([^'\"]+)/", $raw, $m)) {
            foreach ($m[1] as $n) {
                $parts = explode('.', $n);
                $p = implode('.', array_slice($parts, 0, 2));
                $names[$p] = true;
            }
        }
        $ns = implode(', ', array_slice(array_keys($names), 0, 6));
        $lines[] = "| `{$rel}` | {$lc} | {$cnt} | {$ns} |";
    }

    return implode("\n", $lines)."\n";
}

function buildFrontViewsMap(string $root): string
{
    $desktop = [];
    $mobile = [];
    $base = $root.'/resources/views/front';
    if (is_dir($base)) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }
            $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($base) + 1));
            if (str_starts_with($rel, 'mobile/')) {
                $mobile[substr($rel, 7)] = true;
            } else {
                $desktop[$rel] = true;
            }
        }
    }
    ksort($desktop);

    $areas = [];
    foreach (array_keys($desktop) as $rel) {
        $pos = strpos($rel, '/');
        $area = $pos !== false ? substr($rel, 0, $pos) : '(root)';
        $areas[$area][] = $rel;
    }

    $lines = [
        '<!-- 由 scripts/gen-codemap.php 生成，勿手改；更新：composer codemap -->',
        '',
        '# 前台视图（电脑版 ↔ 移动端对照）',
        '',
        '路径相对于 `resources/views/front/`；标记 `[M]` 表示存在 `mobile/` 同名页。',
        '',
    ];

    foreach ($areas as $area => $items) {
        $lines[] = "## {$area} (".count($items).')';
        $lines[] = '';
        $tags = array_map(static function (string $rel) use ($mobile): string {
            $name = str_ends_with($rel, '.blade.php') ? substr($rel, 0, -10) : $rel;
            $short = ($p = strpos($name, '/')) !== false ? substr($name, $p + 1) : $name;

            return isset($mobile[$rel]) ? $short.'[M]' : $short;
        }, $items);
        $lines[] = implode(', ', $tags);
        $lines[] = '';
    }

    return implode("\n", $lines)."\n";
}

function buildConfigLangMap(string $root): string
{
    $lines = [
        '<!-- 由 scripts/gen-codemap.php 生成，勿手改；更新：composer codemap -->',
        '',
        '# 配置、语言与测试索引',
        '',
        '## config/（自定义重点）',
        '',
    ];
    foreach (listPhpFiles($root, 'config') as $rel) {
        $lc = countLines($root.'/'.$rel);
        $lines[] = "- `{$rel}` | {$lc}";
    }

    $lines[] = '';
    $lines[] = '## lang/（7 语结构相同，改键须全语言同步；检查：`php scripts/check-arch.php --lang`）';
    $lines[] = '';
    $zhFiles = glob($root.'/lang/zh_CN/*.php') ?: [];
    sort($zhFiles);
    $lines[] = '文件：'.implode(', ', array_map(static fn (string $f): string => basename($f, '.php'), $zhFiles));
    $locales = array_map('basename', glob($root.'/lang/*', GLOB_ONLYDIR) ?: []);
    sort($locales);
    $lines[] = '语言：'.implode(', ', $locales);

    $lines[] = '';
    $lines[] = '## tests/';
    $lines[] = '';
    foreach (listPhpFiles($root, 'tests') as $rel) {
        $lines[] = "- `{$rel}`";
    }

    return implode("\n", $lines)."\n";
}

/** @return list<string> */
function listPhpFiles(string $root, string $relDir): array
{
    $abs = $root.'/'.$relDir;
    if (! is_dir($abs)) {
        return [];
    }
    $out = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($abs, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.php')) {
            continue;
        }
        $out[] = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
    }
    sort($out);

    return $out;
}

function countLines(string $abs): int
{
    $raw = (string) file_get_contents($abs);

    return substr_count($raw, "\n") + 1;
}

function isDataLike(string $rel): bool
{
    if (str_ends_with($rel, '/FrontTemplates.php') || str_ends_with($rel, '/StarterTemplates.php')) {
        return false;
    }

    return (bool) preg_match('#(I18n|Demo|Templates|Locales|TemplateProducts|ComponentCatalog)\.php$#', $rel);
}

function extractSummary(string $abs): string
{
    $head = (string) file_get_contents($abs, false, null, 0, 1400);
    // 优先取类前的 docblock 第一句
    if (preg_match('#/\*\*\s*(.*?)\s*\*/\s*(?:final\s+|abstract\s+|readonly\s+)*(?:class|interface|trait|enum)\s+\w+#s', $head, $m)) {
        $text = preg_replace('/^\s*\*\s?/m', '', $m[1]) ?? '';
        $text = preg_replace('/@.*/s', '', $text) ?? '';
        $text = trim(preg_replace('/\s+/', ' ', $text) ?? '');
        if ($text !== '') {
            return mb_substr($text, 0, 44);
        }
    }

    return '';
}

function buildFilamentMap(string $root): string
{
    $relDir = 'app/Filament';
    $files = listPhpFiles($root, $relDir);
    $groups = [];
    $resources = [];

    foreach ($files as $rel) {
        $sub = substr($rel, strlen($relDir) + 1);
        if (str_starts_with($sub, 'Resources/')) {
            $parts = explode('/', substr($sub, 10));
            // Resources/{Domain}/{ResourceGroup}/...
            $key = count($parts) >= 2 ? $parts[0].'/'.$parts[1] : $parts[0];
            $resources[$key][] = $rel;

            continue;
        }
        $pos = strpos($sub, '/');
        $group = $pos !== false ? substr($sub, 0, $pos) : '(root)';
        $groups[$group][] = $rel;
    }

    ksort($groups);
    ksort($resources);

    $lines = [
        '<!-- 由 scripts/gen-codemap.php 生成，勿手改；更新：composer codemap -->',
        '',
        '# Filament 后台（资源 / 页面 / 组件）',
        '',
        '共 '.count($files).' 个 PHP 文件（Resource 子文件已按模块折叠，省 token）。',
        '',
    ];

    foreach ($groups as $group => $items) {
        $lines[] = "## {$group} (".count($items).')';
        $lines[] = '';
        foreach ($items as $rel) {
            $abs = $root.'/'.$rel;
            $lc = countLines($abs);
            $note = extractSummary($abs);
            $short = substr($rel, strlen($relDir) + 1);
            $suffix = $note !== '' ? ' | '.$note : '';
            $lines[] = "- `{$short}` ({$lc}){$suffix}";
        }
        $lines[] = '';
    }

    $lines[] = '## Resources ('.count($resources).' 个资源模块)';
    $lines[] = '';
    foreach ($resources as $key => $items) {
        $main = null;
        $subs = [];
        foreach ($items as $rel) {
            $base = basename($rel, '.php');
            if (str_ends_with($base, 'Resource')) {
                $main = $rel;
            } else {
                $subs[] = $base;
            }
        }
        if ($main !== null) {
            $lc = countLines($root.'/'.$main);
            $subStr = $subs !== [] ? ' → '.implode(', ', $subs) : '';
            $lines[] = "- `Resources/{$key}/".basename($main)."` ({$lc}){$subStr}";
        } else {
            $lines[] = "- `Resources/{$key}/` → ".implode(', ', $subs);
        }
    }

    return implode("\n", $lines)."\n";
}
