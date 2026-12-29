<?php

declare(strict_types=1);

/**
 * 一键收工验收（为 AI 节省命令往返与输出 token：只查变更文件、输出一屏摘要）。
 *
 * 步骤：
 *   1. php -l（变更 PHP）
 *   2. Pint --test（变更 PHP，跳过纯数据大文件）
 *   3. check-arch（变更文件：BOM / 规模 / CDN / 顶层 <link> / 批量赋值 / 空 catch …）
 *   4. Blade 编译（变更 Blade）
 *   5. AI 镜像 / 代码地图过期检查（如改动涉及对应源）
 *   6. 前台 HTTP 冒烟 + CDN 断言（仅当改动了前台且 127.0.0.1:8002 在监听）
 *   7. --test：追加映射到的 Feature 测试（bootstrap/cache/config.php 存在时拒绝执行）
 *
 * 用法：
 *   composer verify
 *   composer verify -- --analyse      # 追加变更文件级 PHPStan 类型检查
 *   composer verify -- --test         # 追加映射到的 Feature 测试
 */
$root = dirname(__DIR__);
$runTests = in_array('--test', $argv, true);
$runAnalyse = in_array('--analyse', $argv, true);
$php = escapeshellarg(PHP_BINARY);
$failed = false;

$changed = gitChangedFiles($root);
$phpFiles = array_values(array_filter($changed, static fn (string $f): bool => str_ends_with($f, '.php') && ! str_ends_with($f, '.blade.php') && is_file($root.'/'.$f)));
$bladeFiles = array_values(array_filter($changed, static fn (string $f): bool => str_ends_with($f, '.blade.php') && is_file($root.'/'.$f)));

if ($changed === []) {
    echo "OK verify — 无变更文件\n";
    exit(0);
}

echo 'verify: '.count($changed).' changed ('.count($phpFiles).' php, '.count($bladeFiles)." blade)\n";

// 1. php -l
if ($phpFiles !== []) {
    $lintErr = [];
    foreach ($phpFiles as $f) {
        exec($php.' -l '.escapeshellarg($root.'/'.$f).' 2>&1', $out, $code);
        if ($code !== 0) {
            $lintErr[] = $f.': '.implode(' ', $out);
        }
        $out = [];
    }
    report('php -l', $lintErr === [], $lintErr === [] ? count($phpFiles).' files' : implode("\n  ", $lintErr), $failed);
}

// 2. Pint（仅变更文件）
$pintBin = $root.'/vendor/bin/pint';
if ($phpFiles !== [] && is_file($pintBin)) {
    $fileArgs = implode(' ', array_map(static fn (string $f): string => escapeshellarg($root.'/'.$f), $phpFiles));
    $out = [];
    exec($php.' '.escapeshellarg($pintBin).' --test '.$fileArgs.' 2>&1', $out, $code);
    $detail = $code === 0 ? 'clean' : lastLine($out).'（修：composer fix）';
    report('pint', $code === 0, $detail, $failed);
}

// 3. 架构规则
$out = [];
exec($php.' '.escapeshellarg($root.'/scripts/check-arch.php').' 2>&1', $out, $code);
$summary = trim(implode("\n  ", array_slice($out, -6)));
report('check-arch', $code === 0, $summary, $failed);

// 3b. 可选：变更文件级 PHPStan（--analyse）
$phpstanBin = $root.'/vendor/bin/phpstan';
if ($runAnalyse && $phpFiles !== [] && is_file($phpstanBin)) {
    $scoped = array_values(array_filter(
        $phpFiles,
        static fn (string $f): bool => (bool) preg_match('#^(app/Support|app/Http/Controllers/Front|app/Filament|packages/jalen-filament-theme/src)/#', $f),
    ));
    if ($scoped === []) {
        echo "[SKIP] phpstan — 变更不在分析路径内\n";
    } else {
        $args = implode(' ', array_map(static fn (string $f): string => escapeshellarg($root.'/'.$f), $scoped));
        $out = [];
        exec($php.' '.escapeshellarg($phpstanBin).' analyse --memory-limit=1G --no-progress '.$args.' 2>&1', $out, $code);
        $tail = implode(' | ', array_slice(array_values(array_filter(array_map('trim', $out))), -3));
        report('phpstan', $code === 0, $code === 0 ? count($scoped).' files clean' : $tail, $failed);
    }
}

// 4. Blade 编译语法检查
if ($bladeFiles !== []) {
    $bladeErr = compileBlades($root, $bladeFiles);
    report('blade', $bladeErr === [], $bladeErr === [] ? count($bladeFiles).' compiled' : implode("\n  ", $bladeErr), $failed);
}

// 5. AI 镜像与代码地图新鲜度
$touchedRules = array_filter($changed, static fn (string $f): bool => str_starts_with($f, '.cursor/') || $f === 'scripts/sync-ai-tooling.php');
if ($touchedRules !== []) {
    $out = [];
    exec($php.' '.escapeshellarg($root.'/scripts/sync-ai-tooling.php').' --check 2>&1', $out, $code);
    report('sync-ai', $code === 0, lastLine($out), $failed);
}

$codemapScript = $root.'/scripts/gen-codemap.php';
$touchedCode = array_filter($changed, static fn (string $f): bool => (bool) preg_match('#^(app|routes|packages/jalen-filament-theme/src|resources/views/front)/#', $f));
if ($touchedCode !== [] && is_file($codemapScript)) {
    $out = [];
    exec($php.' '.escapeshellarg($codemapScript).' --check 2>&1', $out, $code);
    if ($code !== 0) {
        echo '[WARN] codemap — 已过期，可运行：composer codemap'.PHP_EOL;
    } else {
        echo "[PASS] codemap — in sync\n";
    }
}

// 6. 前台冒烟（仅当前台改动且 8002 端口在监听）
$touchedFront = array_filter($changed, static fn (string $f): bool => (bool) preg_match('#^(resources/views/front/|public/css/front|routes/front|app/Http/Controllers/Front/)#', $f));
if ($touchedFront !== [] && portOpen('127.0.0.1', 8002)) {
    $smokeErr = frontSmoke('http://127.0.0.1:8002');
    report('front-smoke', $smokeErr === [], $smokeErr === [] ? '/, /about, front.css = 200 & no CDN' : implode('; ', $smokeErr), $failed);
}

// 7. 映射测试（可选 --test）
if ($runTests) {
    if (is_file($root.'/bootstrap/cache/config.php')) {
        report('tests', false, '存在 bootstrap/cache/config.php，禁止跑测试（先 php artisan optimize:clear）', $failed);
    } else {
        $tests = mapTests($changed);
        if ($tests === []) {
            echo "[SKIP] tests — 无直接映射测试\n";
        } else {
            $out = [];
            $testArgs = implode(' ', array_map('escapeshellarg', $tests));
            exec($php.' '.escapeshellarg($root.'/artisan').' test '.$testArgs.' 2>&1', $out, $code);
            $tail = implode(' | ', array_filter(array_map('trim', array_slice($out, -3))));
            report('tests', $code === 0, implode(', ', $tests).' → '.$tail, $failed);
        }
    }
}

exit($failed ? 1 : 0);

function report(string $name, bool $ok, string $detail, bool &$failed): void
{
    $tag = $ok ? 'PASS' : 'FAIL';
    echo "[{$tag}] {$name} — {$detail}\n";
    if (! $ok) {
        $failed = true;
    }
}

/** @param list<string> $lines */
function lastLine(array $lines): string
{
    $lines = array_values(array_filter(array_map('trim', $lines), static fn (string $l): bool => $l !== ''));

    return $lines === [] ? 'ok' : (string) end($lines);
}

/** @return list<string> */
function gitChangedFiles(string $root): array
{
    $out = (string) shell_exec('git -C '.escapeshellarg($root).' status --porcelain -uall');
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
        $files[] = str_replace('\\', '/', trim($path, '"'));
    }

    return array_values(array_unique($files));
}

/**
 * @param  list<string>  $bladeFiles
 * @return list<string>
 */
function compileBlades(string $root, array $bladeFiles): array
{
    require_once $root.'/vendor/autoload.php';
    $app = require $root.'/bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    /** @var Illuminate\View\Compilers\BladeCompiler $compiler */
    $compiler = $app->make('blade.compiler');
    $errors = [];

    foreach ($bladeFiles as $rel) {
        try {
            $compiled = $compiler->compileString((string) file_get_contents($root.'/'.$rel));
            $tmp = tempnam(sys_get_temp_dir(), 'jft_blade_');
            if ($tmp === false) {
                continue;
            }
            file_put_contents($tmp, $compiled);
            $out = [];
            exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($tmp).' 2>&1', $out, $code);
            @unlink($tmp);
            if ($code !== 0) {
                $errors[] = $rel.': '.lastLine($out);
            }
        } catch (Throwable $e) {
            $errors[] = $rel.': '.$e->getMessage();
        }
    }

    return $errors;
}

function portOpen(string $host, int $port): bool
{
    $fp = @fsockopen($host, $port, $errno, $errstr, 0.4);
    if ($fp === false) {
        return false;
    }
    fclose($fp);

    return true;
}

/** @return list<string> */
function frontSmoke(string $base): array
{
    $errors = [];
    $ctx = stream_context_create(['http' => ['timeout' => 3, 'ignore_errors' => true]]);
    foreach (['/', '/about', '/css/front.css'] as $path) {
        $body = @file_get_contents($base.$path, false, $ctx);
        $status = $http_response_header[0] ?? '';
        if ($body === false || ! str_contains($status, ' 200 ')) {
            $errors[] = "{$path} ({$status})";
            continue;
        }
        if ($path === '/' && preg_match('/cdn\.tailwindcss\.com|fonts\.googleapis\.com/i', $body)) {
            $errors[] = '/ contains unauthorized CDN';
        }
    }

    return $errors;
}

/**
 * 根据变更路径映射到最小相关测试集（避免默认跑全量）。
 *
 * @param  list<string>  $changed
 * @return list<string>
 */
function mapTests(array $changed): array
{
    $map = [
        '#FrontTemplates|Templates/|skins/applied|templates/previews|front-meridian|front-mobile-starter#' => ['tests/Feature/Mobile/ContentMobileTest.php'],
        '#resources/views/front/mobile/|app/Support/Mobile/|FrontView#' => ['tests/Feature/Mobile/ContentMobileTest.php'],
        '#Forum/#' => ['tests/Feature/Mobile/ForumMobileTest.php'],
        '#Shop/#' => ['tests/Feature/Mobile/ShopMobileTest.php'],
        '#AiCs/#' => ['tests/Feature/AiCsTest.php'],
    ];

    $picked = [];
    foreach ($changed as $f) {
        if (str_starts_with($f, 'tests/') && str_ends_with($f, 'Test.php')) {
            $picked[] = $f;
        }
        foreach ($map as $pattern => $tests) {
            if (preg_match($pattern, $f)) {
                array_push($picked, ...$tests);
            }
        }
    }

    $picked = array_values(array_unique($picked));

    return array_values(array_filter($picked, static fn (string $t): bool => is_file(dirname(__DIR__).'/'.$t)));
}
