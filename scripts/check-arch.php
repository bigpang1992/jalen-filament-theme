<?php

declare(strict_types=1);

/**
 * 架构与规范守门脚本（面向 AI 开发：快速、输出极简、默认只查变更文件）。
 *
 * 用法：
 *   php scripts/check-arch.php                  # 只查 git 变更文件（未暂存 + 已暂存 + 未跟踪）
 *   php scripts/check-arch.php --all            # 全仓扫描（仅报告，exit 0）
 *   php scripts/check-arch.php --files a.php b  # 指定文件
 *   php scripts/check-arch.php --lang           # 额外检查 lang/* 各语言键一致性
 */
$root = dirname(__DIR__);
$args = array_slice($argv, 1);
$scanAll = in_array('--all', $args, true);
$checkLang = in_array('--lang', $args, true);
$filesArgIdx = array_search('--files', $args, true);

if ($filesArgIdx !== false) {
    $targets = array_values(array_filter(array_slice($args, $filesArgIdx + 1), static fn (string $a): bool => ! str_starts_with($a, '--')));
    $newFiles = array_flip(gitNewFiles($root));
} elseif ($scanAll) {
    $targets = allCodeFiles($root);
    $newFiles = [];
} else {
    $targets = gitChangedFiles($root);
    $newFiles = array_flip(gitNewFiles($root));
}

$errors = [];
$warnings = [];

foreach ($targets as $rel) {
    $rel = str_replace('\\', '/', ltrim($rel, './'));
    $abs = $root.'/'.$rel;
    if (! is_file($abs)) {
        continue;
    }
    if (! preg_match('/\.(php|blade\.php|css|js)$/', $rel)) {
        continue;
    }

    $raw = (string) file_get_contents($abs);
    $isNew = isset($newFiles[$rel]);
    $isPhp = str_ends_with($rel, '.php') && ! str_ends_with($rel, '.blade.php');
    $isBlade = str_ends_with($rel, '.blade.php');
    $isExemptData = isExemptDataFile($rel);
    $lines = preg_split("/\r\n|\n|\r/", $raw) ?: [];
    $lineCount = count($lines);

    // 1. UTF-8 BOM（会导致 Livewire morph 黑屏）
    if (str_starts_with($raw, "\xEF\xBB\xBF")) {
        $errors[] = "{$rel}:1 bom UTF-8 BOM 禁止（剥掉 EF BB BF）";
    }

    // 2. 规模硬上限（仅新文件报错；存量超限文件在编辑时告警）
    if (! $isExemptData && inScanScope($rel)) {
        $limit = $isBlade ? 400 : ($isPhp ? 600 : null);
        $warnLimit = $isBlade ? 250 : ($isPhp ? 400 : null);
        if ($limit !== null && $lineCount > $limit) {
            if ($isNew) {
                $errors[] = "{$rel}:1 size {$lineCount} 行 > 硬上限 {$limit}";
            } else {
                $warnings[] = "{$rel}:1 size 存量超限 {$lineCount} 行（新逻辑请抽离，勿继续膨胀）";
            }
        } elseif ($warnLimit !== null && $lineCount > $warnLimit && $isNew) {
            $warnings[] = "{$rel}:1 size 新文件 {$lineCount} 行 > 警戒线 {$warnLimit}";
        }
    }

    // 3. 前台 Blade 禁止未授权外链 CDN
    if ($isBlade && str_starts_with($rel, 'resources/views/front/')) {
        foreach ($lines as $i => $line) {
            if (preg_match('/cdn\.tailwindcss\.com|fonts\.googleapis\.com|fonts\.gstatic\.com|unpkg\.com|cdn\.jsdelivr\.net|cdn\.bootcdn\.net/i', $line)) {
                $errors[] = "{$rel}:".($i + 1).' csp-cdn 禁止外链 CDN（默认 CSP 只允许 self）';
            }
        }
    }

    // 4. Filament Page/Widget Blade 顶层禁止 <link rel="stylesheet">
    if ($isBlade && preg_match('#^(resources/views/filament/|packages/jalen-filament-theme/resources/views/)#', $rel)) {
        $head = implode("\n", array_slice($lines, 0, 12));
        if (preg_match('/<link\b[^>]*rel=["\']stylesheet["\']/i', $head)) {
            $errors[] = "{$rel}:1 filament-top-link 禁止在视图顶层写 <link stylesheet>（走 HEAD_END hook）";
        }
    }

    // 5. PHP 规则
    if ($isPhp && inScanScope($rel) && ! $isExemptData) {
        // 5a. 新 PHP 业务类必须 declare(strict_types=1)
        if ($isNew && ! str_starts_with($rel, 'database/') && ! str_starts_with($rel, 'routes/') && ! str_starts_with($rel, 'config/') && ! str_contains($rel, '/lang/')) {
            if (! preg_match('/declare\s*\(\s*strict_types\s*=\s*1\s*\)/', $raw)) {
                $warnings[] = "{$rel}:1 strict-types 新建 PHP 文件建议加 declare(strict_types=1);";
            }
        }

        // 5b. 行级危险模式
        foreach ($lines as $i => $line) {
            $trim = ltrim($line);
            if (str_starts_with($trim, '//') || str_starts_with($trim, '*') || str_starts_with($trim, '/*')) {
                continue;
            }
            $ln = $i + 1;

            if (preg_match('/->\s*(create|update|fill|forceFill)\s*\(\s*\$request->all\s*\(/', $line)) {
                $errors[] = "{$rel}:{$ln} mass-assign 禁止直接把 \$request->all() 传入写库（用 validated() 或白名单）";
            }
            if (preg_match('/catch\s*\([^)]+\)\s*\{\s*\}/', $line)) {
                $errors[] = "{$rel}:{$ln} empty-catch 禁止空 catch（至少记录日志或说明原因）";
            }
            if (preg_match('/\b(whereRaw|orderByRaw|havingRaw|selectRaw|DB::raw)\s*\(\s*["\'][^"\']*\$[a-zA-Z_]/', $line)) {
                $warnings[] = "{$rel}:{$ln} raw-sql 疑似拼接变量，请改用参数绑定或白名单";
            }
            if (preg_match('/\benv\s*\(\s*["\']/', $line) && ! str_starts_with($rel, 'config/') && ! str_starts_with($rel, 'scripts/')) {
                $warnings[] = "{$rel}:{$ln} env-outside-config 业务代码勿直接调 env()（走 config()）";
            }
            if (preg_match('#[\'"]/admin(/|\'|")#', $line) && str_contains($rel, 'app/') && ! str_contains($rel, 'config/')) {
                $warnings[] = "{$rel}:{$ln} hardcode-admin 疑似写死 /admin（用 config('jalen-foundation.admin_path')）";
            }

            // 5f. 领域边界与防腐层守门
            if (str_starts_with($rel, 'app/Support/') && ! str_starts_with($rel, 'app/Support/Shared/') && preg_match('/^\s*use\s+App\\\\Filament\\\\/', $line)) {
                $errors[] = "{$rel}:{$ln} domain-ui-leak 领域服务禁止直接依赖 App\\Filament\\*（请走 App\\Contracts\\AdminUrlResolver）";
            }
            if (str_starts_with($rel, 'packages/jalen-filament-theme/src/') && $rel !== 'packages/jalen-filament-theme/src/Foundation/FoundationConfig.php' && (preg_match('/^\s*use\s+App\\\\/', $line) || str_contains($line, "'App\\\\Filament\\\\'"))) {
                $errors[] = "{$rel}:{$ln} pkg-app-leak 通用包禁止依赖或硬编码 App\\*（走 FoundationConfig）";
            }
            if (str_starts_with($rel, 'app/Support/') && preg_match('/DB::table\(\s*[\'"]admin_role_(permissions|menu|users)[\'"]/', $line)) {
                $errors[] = "{$rel}:{$ln} cross-table-write 禁止应用层直写 admin_role_* 表（走 RbacAssignmentService）";
            }
            if (str_starts_with($rel, 'app/Support/AiCs/') && preg_match('/^\s*use\s+App\\\\Models\\\\(Cms|Landing|Shop|Forum)\\\\/', $line)) {
                $errors[] = "{$rel}:{$ln} aics-cross-model AI 客服禁止直引其他业务域 Model（走 KnowledgeSourceProvider / PrivateFactProvider）";
            }
            if (preg_match('#^app/Support/Shop/(ShopOrderRewards|ShopReviews)\.php$#', $rel) && preg_match('/^\s*use\s+App\\\\(Models|Support)\\\\Forum\\\\/', $line)) {
                $errors[] = "{$rel}:{$ln} shop-forum-leak 请通过 App\\Contracts\\* 防腐端口访问论坛域";
            }
            if (preg_match('#^app/Support/Forum/(ForumAuthorIncome)\.php$#', $rel) && preg_match('/^\s*use\s+App\\\\(Models\\\\Shop\\\\|Support\\\\ShopWallet)/', $line)) {
                $errors[] = "{$rel}:{$ln} forum-shop-leak 请通过 WalletLedgerPort 访问电商钱包";
            }
        }

        // 5c. 跨行空 catch
        if (preg_match_all('/catch\s*\([^)]+\)\s*\{\s*\n\s*\}/', $raw, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[0] as $hit) {
                $ln = substr_count(substr($raw, 0, $hit[1]), "\n") + 1;
                $errors[] = "{$rel}:{$ln} empty-catch 禁止空 catch";
            }
        }

        // 5d. 新文件单方法过长（粗检）
        if ($isNew) {
            checkLongMethods($rel, $lines, $warnings);
        }

        // 5e. Blade 未清洗输出仅警告
    }

    // 6. Blade {!! !!} 提示
    if ($isBlade && ! str_contains($rel, 'vendor/') && ! str_contains($rel, 'errors/')) {
        foreach ($lines as $i => $line) {
            if (str_contains($line, '{!!') && ! preg_match('/HtmlSanitizer|e\(|nl2br|__|trans\(|@json|json_encode|->render\(|renderPost\(|->svg\(|pageContent|content\b/i', $line)) {
                $warnings[] = "{$rel}:".($i + 1).' raw-blade {!! !!} 请确认已清洗或仅含可信 HTML';
            }
        }
    }
}

if ($checkLang) {
    checkLangParity($root, $warnings);
}

$total = count($targets);
if ($errors === [] && $warnings === []) {
    echo "OK check-arch ({$total} files)\n";
    exit(0);
}

foreach ($errors as $e) {
    echo "ERR  {$e}\n";
}
foreach (array_slice($warnings, 0, $scanAll ? 60 : 30) as $w) {
    echo "WARN {$w}\n";
}
if (count($warnings) > ($scanAll ? 60 : 30)) {
    echo 'WARN ... +'.(count($warnings) - ($scanAll ? 60 : 30))." more\n";
}
echo sprintf("Summary: %d errors, %d warnings (%d files)\n", count($errors), count($warnings), $total);

exit($scanAll || $errors === [] ? 0 : 1);

function inScanScope(string $rel): bool
{
    return (bool) preg_match('#^(app|routes|packages/jalen-filament-theme/src|resources/views|tests)/#', $rel);
}

function isExemptDataFile(string $rel): bool
{
    if (str_ends_with($rel, '/FrontTemplates.php') || str_ends_with($rel, '/StarterTemplates.php')) {
        return false;
    }

    return (bool) preg_match('#(I18n\.php|Demo\.php|Templates\.php|Locales\.php|TemplateProducts\.php|ComponentCatalog\.php)$#', $rel)
        || str_contains($rel, 'app/Support/Templates/Starter/')
        || str_contains($rel, 'database/migrations/')
        || str_contains($rel, 'database/seeders/');
}

/** @return list<string> */
function gitChangedFiles(string $root): array
{
    $cmd = 'git -C '.escapeshellarg($root).' status --porcelain -uall';
    $out = (string) shell_exec($cmd);
    $files = [];
    foreach (preg_split("/\r\n|\n|\r/", $out) ?: [] as $line) {
        if (strlen($line) < 4) {
            continue;
        }
        $status = substr($line, 0, 2);
        if (str_contains($status, 'D')) {
            continue;
        }
        $path = trim(substr($line, 3));
        if (str_contains($path, ' -> ')) {
            $path = trim((string) substr($path, strrpos($path, ' -> ') + 4));
        }
        $files[] = trim($path, '"');
    }

    return array_values(array_unique($files));
}

/** @return list<string> */
function gitNewFiles(string $root): array
{
    $cmd = 'git -C '.escapeshellarg($root).' status --porcelain -uall';
    $out = (string) shell_exec($cmd);
    $files = [];
    foreach (preg_split("/\r\n|\n|\r/", $out) ?: [] as $line) {
        if (strlen($line) < 4) {
            continue;
        }
        $status = substr($line, 0, 2);
        if ($status === '??' || str_starts_with($status, 'A')) {
            $files[] = trim(substr($line, 3), '"');
        }
    }

    return $files;
}

/** @return list<string> */
function allCodeFiles(string $root): array
{
    $dirs = ['app', 'routes', 'packages/jalen-filament-theme/src', 'resources/views'];
    $out = [];
    foreach ($dirs as $d) {
        $abs = $root.'/'.$d;
        if (! is_dir($abs)) {
            continue;
        }
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($abs, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if (! $file->isFile()) {
                continue;
            }
            $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
            if (preg_match('/\.(php|blade\.php)$/', $rel)) {
                $out[] = $rel;
            }
        }
    }
    sort($out);

    return $out;
}

/**
 * @param  list<string>  $lines
 * @param  list<string>  $warnings
 */
function checkLongMethods(string $rel, array $lines, array &$warnings): void
{
    $count = count($lines);
    for ($i = 0; $i < $count; $i++) {
        if (! preg_match('/^\s*(?:public|protected|private|static|\s)*function\s+(\w+)\s*\(/', $lines[$i], $m)) {
            continue;
        }
        $name = $m[1];
        $depth = 0;
        $started = false;
        for ($j = $i; $j < $count; $j++) {
            $depth += substr_count($lines[$j], '{') - substr_count($lines[$j], '}');
            if (str_contains($lines[$j], '{')) {
                $started = true;
            }
            if ($started && $depth <= 0) {
                $len = $j - $i + 1;
                if ($len > 120) {
                    $warnings[] = "{$rel}:".($i + 1)." method-len {$name}() = {$len} 行（硬上限 120）";
                }
                break;
            }
        }
    }
}

/** @param list<string> $warnings */
function checkLangParity(string $root, array &$warnings): void
{
    $baseDir = $root.'/lang/zh_CN';
    if (! is_dir($baseDir)) {
        return;
    }
    $allLocales = array_values(array_filter(array_map('basename', glob($root.'/lang/*', GLOB_ONLYDIR) ?: []), static fn (string $l): bool => $l !== 'zh_CN'));
    foreach (glob($baseDir.'/*.php') ?: [] as $baseFile) {
        $name = basename($baseFile);
        if ($name === 'validation.php') {
            continue;
        }
        // 后台/认证仅双语（zh_CN + en）；前台 front*/forum* 需 7 语一致
        $isFront = str_starts_with($name, 'front') || str_starts_with($name, 'forum');
        $locales = $isFront ? $allLocales : array_values(array_intersect($allLocales, ['en']));

        $baseKeys = flattenKeys(loadLangArray($baseFile));
        foreach ($locales as $locale) {
            $other = $root."/lang/{$locale}/{$name}";
            if (! is_file($other)) {
                $warnings[] = "lang/{$locale}/{$name}:1 lang-missing 缺少对应语言文件";
                continue;
            }
            $missing = array_diff($baseKeys, flattenKeys(loadLangArray($other)));
            if ($missing !== []) {
                $sample = implode(', ', array_slice($missing, 0, 5));
                $warnings[] = "lang/{$locale}/{$name}:1 lang-keys 缺少 ".count($missing)." 键（如 {$sample}）";
            }
        }
    }
}

/** @return array<mixed> */
function loadLangArray(string $file): array
{
    $data = require $file;

    return is_array($data) ? $data : [];
}

/**
 * @param  array<mixed>  $arr
 * @return list<string>
 */
function flattenKeys(array $arr, string $prefix = ''): array
{
    $out = [];
    foreach ($arr as $k => $v) {
        $key = $prefix === '' ? (string) $k : $prefix.'.'.$k;
        if (is_array($v) && $v !== [] && array_keys($v) !== range(0, count($v) - 1)) {
            array_push($out, ...flattenKeys($v, $key));
        } else {
            $out[] = $key;
        }
    }

    return $out;
}
