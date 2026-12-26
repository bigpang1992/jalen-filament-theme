<?php

declare(strict_types=1);

/**
 * 将 `.cursor/rules` + `.cursor/skills` 同步到主流 AI 编程工具的项目级目录。
 *
 * 真源只改 `.cursor/`；改完后跑本脚本再提交镜像产物。
 *
 * 用法：
 *   php scripts/sync-ai-tooling.php
 *   php scripts/sync-ai-tooling.php --check
 *   composer sync-ai
 */

$root = dirname(__DIR__);
$checkOnly = in_array('--check', $argv, true);

$tools = [
    'trae' => [
        'label' => 'Trae（中文版 Trae CN / 国际版共用项目目录）',
        'rulesDir' => '.trae/rules',
        'skillsDir' => '.trae/skills',
        'rulesFormat' => 'md',
        'userHomes' => ['中文版' => '~/.trae-cn', '国际版' => '~/.trae'],
    ],
    'codebuddy' => [
        'label' => 'CodeBuddy（中文版 / 国际版共用 .codebuddy）',
        'rulesDir' => '.codebuddy/rules',
        'skillsDir' => '.codebuddy/skills',
        'rulesFormat' => 'codebuddy',
        'userHomes' => ['中文版/国际版' => '~/.codebuddy'],
    ],
    'qoder' => [
        'label' => 'Qoder（中文版 / 国际版共用 .qoder）',
        'rulesDir' => '.qoder/rules',
        'skillsDir' => '.qoder/skills',
        'rulesFormat' => 'md',
        'userHomes' => ['中文版/国际版' => '~/.qoder'],
    ],
    'dsh' => [
        'label' => 'DeepSeek Harness',
        'rulesDir' => null,
        'skillsDir' => '.dsh/skills',
        'rulesFormat' => null,
        'userHomes' => ['默认' => '~/.dsh'],
    ],
    'agents' => [
        'label' => 'Agent Skills 规范（.agents，Antigravity/Trae/DSH 等可识别）',
        'rulesDir' => '.agents/rules',
        'skillsDir' => '.agents/skills',
        'rulesFormat' => 'md',
        'userHomes' => ['默认' => '~/.agents'],
    ],
    'claude' => [
        'label' => 'Claude Code（技能镜像；指令见根 CLAUDE.md）',
        'rulesDir' => null,
        'skillsDir' => '.claude/skills',
        'rulesFormat' => null,
        'userHomes' => ['默认' => '~/.claude'],
    ],
];

$banner = <<<'MD'
<!--
  本文件由 scripts/sync-ai-tooling.php 从 .cursor/ 生成，请勿手改。
  真源：.cursor/rules 与 .cursor/skills；改完后执行：php scripts/sync-ai-tooling.php
-->

MD;

$sourceRules = $root.DIRECTORY_SEPARATOR.'.cursor'.DIRECTORY_SEPARATOR.'rules';
$sourceSkills = $root.DIRECTORY_SEPARATOR.'.cursor'.DIRECTORY_SEPARATOR.'skills';

if (! is_dir($sourceRules) || ! is_dir($sourceSkills)) {
    fwrite(STDERR, "缺少真源目录 .cursor/rules 或 .cursor/skills\n");
    exit(1);
}

$ruleFiles = glob($sourceRules.DIRECTORY_SEPARATOR.'*.mdc') ?: [];
$skillDirs = array_values(array_filter(glob($sourceSkills.DIRECTORY_SEPARATOR.'*') ?: [], 'is_dir'));
sort($ruleFiles);
sort($skillDirs);

$planned = [];
$mismatches = [];

foreach ($tools as $toolKey => $tool) {
    $rulesRel = $tool['rulesDir'];
    $skillsRel = $tool['skillsDir'];
    $rulesPathPrefix = $rulesRel ? $rulesRel.'/' : '.cursor/rules/';
    $skillsPathPrefix = $skillsRel ? $skillsRel.'/' : '.cursor/skills/';

    if ($rulesRel !== null && $tool['rulesFormat'] !== null) {
        foreach ($ruleFiles as $ruleFile) {
            $base = basename($ruleFile, '.mdc');
            $body = rewritePaths((string) file_get_contents($ruleFile), $rulesPathPrefix, $skillsPathPrefix);
            $body = ensureGeneratedBanner($body, $banner);

            if ($tool['rulesFormat'] === 'md') {
                $rel = $rulesRel.'/'.$base.'.md';
                $planned[$rel] = $body;
            } elseif ($tool['rulesFormat'] === 'codebuddy') {
                $planned[$rulesRel.'/'.$base.'.md'] = $body;
                $planned[$rulesRel.'/'.$base.'/RULE.mdc'] = $body;
            }
        }
    }

    if ($skillsRel !== null) {
        foreach ($skillDirs as $skillDir) {
            $name = basename($skillDir);
            $skillFile = $skillDir.DIRECTORY_SEPARATOR.'SKILL.md';
            if (! is_file($skillFile)) {
                continue;
            }
            $body = rewritePaths((string) file_get_contents($skillFile), $rulesPathPrefix, $skillsPathPrefix);
            $body = ensureGeneratedBanner($body, $banner);
            $planned[$skillsRel.'/'.$name.'/SKILL.md'] = $body;

            foreach (rglobFiles($skillDir) as $extra) {
                $relExtra = substr($extra, strlen($skillDir) + 1);
                if ($relExtra === 'SKILL.md' || str_ends_with($relExtra, DIRECTORY_SEPARATOR.'SKILL.md')) {
                    continue;
                }
                $rel = $skillsRel.'/'.$name.'/'.str_replace(DIRECTORY_SEPARATOR, '/', $relExtra);
                $planned[$rel] = (string) file_get_contents($extra);
            }
        }
    }
}

$managedPrefixes = [
    '.trae/rules/',
    '.trae/skills/',
    '.codebuddy/rules/',
    '.codebuddy/skills/',
    '.qoder/rules/',
    '.qoder/skills/',
    '.dsh/skills/',
    '.agents/skills/',
    '.claude/skills/',
];

$existingManaged = [];
foreach ($managedPrefixes as $prefix) {
    $abs = $root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, rtrim($prefix, '/'));
    if (! is_dir($abs)) {
        continue;
    }
    foreach (rglobFiles($abs) as $file) {
        $rel = str_replace(DIRECTORY_SEPARATOR, '/', substr($file, strlen($root) + 1));
        $existingManaged[$rel] = true;
    }
}

$toDelete = array_diff_key($existingManaged, $planned);

if ($checkOnly) {
    foreach ($planned as $rel => $content) {
        $abs = $root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $rel);
        if (! is_file($abs)) {
            $mismatches[] = "missing: {$rel}";
            continue;
        }
        if ((string) file_get_contents($abs) !== $content) {
            $mismatches[] = "stale: {$rel}";
        }
    }
    foreach (array_keys($toDelete) as $rel) {
        $mismatches[] = "orphan: {$rel}";
    }

    if ($mismatches === []) {
        echo "OK sync-ai-tooling — ".count($planned)." files in sync\n";
        exit(0);
    }

    fwrite(STDERR, "OUT OF SYNC (".count($mismatches)."):\n");
    foreach (array_slice($mismatches, 0, 40) as $line) {
        fwrite(STDERR, "  {$line}\n");
    }
    if (count($mismatches) > 40) {
        fwrite(STDERR, '  ... +'.(count($mismatches) - 40)." more\n");
    }
    fwrite(STDERR, "Run: php scripts/sync-ai-tooling.php\n");
    exit(1);
}

foreach (array_keys($toDelete) as $rel) {
    $abs = $root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $rel);
    if (is_file($abs)) {
        unlink($abs);
        echo "del  {$rel}\n";
    }
}

foreach ($planned as $rel => $content) {
    $abs = $root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $rel);
    $dir = dirname($abs);
    if (! is_dir($dir) && ! mkdir($dir, 0777, true) && ! is_dir($dir)) {
        fwrite(STDERR, "无法创建目录: {$dir}\n");
        exit(1);
    }

    $prev = is_file($abs) ? (string) file_get_contents($abs) : null;
    if ($prev === $content) {
        continue;
    }
    file_put_contents($abs, $content);
    echo ($prev === null ? 'add  ' : 'upd  ').$rel."\n";
}

writePointerFiles($root);
pruneEmptyDirs($root, $managedPrefixes);

echo "\nSynced ".count($planned)." files for tools: ".implode(', ', array_keys($tools))."\n";
echo "Canonical source: .cursor/rules + .cursor/skills\n";
echo "Docs: docs/ai-tooling.md\n";

function rewritePaths(string $content, string $rulesPrefix, string $skillsPrefix): string
{
    $content = str_replace('.cursor/rules/', $rulesPrefix, $content);
    $content = str_replace('.cursor/skills/', $skillsPrefix, $content);
    $content = str_replace('Cursor Shell', 'IDE/Agent 后台 Shell', $content);

    // 镜像目标多为 *.md；CodeBuddy IDE 另有 RULE.mdc，正文引用统一写成 .md
    if ($rulesPrefix !== '.cursor/rules/') {
        $escaped = preg_quote(rtrim($rulesPrefix, '/'), '/');
        $content = preg_replace('/('.$escaped.'\/[A-Za-z0-9._-]+)\.mdc\b/', '$1.md', $content) ?? $content;
    }

    return $content;
}

function ensureGeneratedBanner(string $content, string $banner): string
{
    if (str_contains($content, 'scripts/sync-ai-tooling.php')) {
        return $content;
    }

    if (str_starts_with(ltrim($content), '---')) {
        $parts = preg_split('/^---\s*$/m', $content, 3);
        if (is_array($parts) && count($parts) >= 3) {
            return '---'.$parts[1].'---'."\n\n".trim($banner)."\n".ltrim($parts[2]);
        }
    }

    return $banner.$content;
}

/** @return list<string> */
function rglobFiles(string $dir): array
{
    $out = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $file) {
        if ($file->isFile()) {
            $out[] = $file->getPathname();
        }
    }
    sort($out);

    return $out;
}

/** @param list<string> $prefixes */
function pruneEmptyDirs(string $root, array $prefixes): void
{
    foreach ($prefixes as $prefix) {
        $abs = $root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, rtrim($prefix, '/'));
        if (! is_dir($abs)) {
            continue;
        }
        $dirs = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($abs, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $file) {
            if ($file->isDir()) {
                $dirs[] = $file->getPathname();
            }
        }
        foreach ($dirs as $dir) {
            if (count(scandir($dir) ?: []) === 2) {
                @rmdir($dir);
            }
        }
    }
}

function writePointerFiles(string $root): void
{
    $claude = <<<'MD'
# CLAUDE.md — Jalen Filament Starter

本文件给 **Claude Code** 等读取 `CLAUDE.md` 的工具用。

项目协作约定、启动方式、易踩坑以根目录 **[AGENTS.md](AGENTS.md)** 为准（请先读完）。

细则与技能：

- 真源：`.cursor/rules/`、`.cursor/skills/`
- 本工具技能镜像：`.claude/skills/`（由 `php scripts/sync-ai-tooling.php` 生成）
- 多工具矩阵与中英文版目录差异：见 [docs/ai-tooling.md](docs/ai-tooling.md)

改规则/技能只改 `.cursor/`，然后跑同步脚本。
MD;

    $codebuddy = <<<'MD'
# CODEBUDDY.md — Jalen Filament Starter

本文件给 **CodeBuddy**（中文版 / 国际版）作项目记忆入口。

完整约定见根目录 **[AGENTS.md](AGENTS.md)**。

- 项目规则：`.codebuddy/rules/`（CLI 用 `*.md`，IDE 另有 `*/RULE.mdc`）
- 项目技能：`.codebuddy/skills/`
- 真源仍是 `.cursor/`；改完执行 `php scripts/sync-ai-tooling.php`
- 说明： [docs/ai-tooling.md](docs/ai-tooling.md)
MD;

    $copilotDir = $root.DIRECTORY_SEPARATOR.'.github';
    if (! is_dir($copilotDir)) {
        mkdir($copilotDir, 0777, true);
    }

    $copilot = <<<'MD'
# GitHub Copilot — Jalen Filament Starter

Follow repository root **AGENTS.md** for language, commit style, security, PHP 8.3+, admin path, CSP, and package vs app boundaries.

Key pointers:

- Change map and gates live under `.cursor/rules/` (synced to other AI IDEs via `scripts/sync-ai-tooling.php`).
- Do not introduce Tailwind CDN / Google Fonts on the front; use `public/css/front.css` (`jf-` classes).
- Admin path is `ADMIN_PATH` from `.env` (default `j7p3w8`), never hardcode `/admin`.
- Demo `.env` is intentionally tracked; never remove it from git tracking; rotate secrets for production.

See `docs/ai-tooling.md` for Cursor / Trae / CodeBuddy / Qoder / DeepSeek Harness layouts.
MD;

    file_put_contents($root.DIRECTORY_SEPARATOR.'CLAUDE.md', $claude."\n");
    file_put_contents($root.DIRECTORY_SEPARATOR.'CODEBUDDY.md', $codebuddy."\n");
    file_put_contents($copilotDir.DIRECTORY_SEPARATOR.'copilot-instructions.md', $copilot."\n");
}
