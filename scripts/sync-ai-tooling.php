<?php

declare(strict_types=1);

/**
 * 将 `.cursor/rules` + `.cursor/skills` 精简同步到主流 AI 编程工具的项目级目录。
 *
 * 省 token 策略：
 * - 真源只在 `.cursor/`；各工具镜像目录**只生成** `00-core.md`（常驻核心）+ `01-index.md`（按需规则索引，指向真源）+ 技能。
 * - 不再把 10+ 份详细规则复制到 6 个目录（避免 grep 命中 7 份副本、各工具全量常驻烧 token）。
 *
 * 用法：
 *   php scripts/sync-ai-tooling.php
 *   php scripts/sync-ai-tooling.php --check
 */
$root = dirname(__DIR__);
$checkOnly = in_array('--check', $argv, true);

$tools = [
    'trae' => ['rulesDir' => '.trae/rules', 'skillsDir' => '.trae/skills', 'rulesFormat' => 'md'],
    'codebuddy' => ['rulesDir' => '.codebuddy/rules', 'skillsDir' => '.codebuddy/skills', 'rulesFormat' => 'codebuddy'],
    'qoder' => ['rulesDir' => '.qoder/rules', 'skillsDir' => '.qoder/skills', 'rulesFormat' => 'md'],
    'dsh' => ['rulesDir' => null, 'skillsDir' => '.dsh/skills', 'rulesFormat' => null],
    'agents' => ['rulesDir' => '.agents/rules', 'skillsDir' => '.agents/skills', 'rulesFormat' => 'md'],
    'claude' => ['rulesDir' => null, 'skillsDir' => '.claude/skills', 'rulesFormat' => null],
];

$banner = <<<'MD'
<!--
  由 scripts/sync-ai-tooling.php 从 .cursor/ 生成，请勿手改。
  真源：.cursor/rules 与 .cursor/skills；修改后执行：composer sync-ai
-->

MD;

$sourceRules = $root.DIRECTORY_SEPARATOR.'.cursor'.DIRECTORY_SEPARATOR.'rules';
$sourceSkills = $root.DIRECTORY_SEPARATOR.'.cursor'.DIRECTORY_SEPARATOR.'skills';
$coreFile = $sourceRules.DIRECTORY_SEPARATOR.'00-core.mdc';

if (! is_file($coreFile) || ! is_dir($sourceSkills)) {
    fwrite(STDERR, "缺少真源 .cursor/rules/00-core.mdc 或 .cursor/skills\n");
    exit(1);
}

$ruleFiles = glob($sourceRules.DIRECTORY_SEPARATOR.'*.mdc') ?: [];
$skillDirs = array_values(array_filter(glob($sourceSkills.DIRECTORY_SEPARATOR.'*') ?: [], 'is_dir'));
sort($ruleFiles);
sort($skillDirs);

$coreRaw = (string) file_get_contents($coreFile);
$indexBody = buildRulesIndex($ruleFiles, $banner);

$planned = [];
foreach ($tools as $tool) {
    $rulesRel = $tool['rulesDir'];
    $skillsRel = $tool['skillsDir'];
    $skillsPrefix = $skillsRel !== null ? $skillsRel.'/' : '.cursor/skills/';

    if ($rulesRel !== null) {
        // 规则正文引用保持指向真源 `.cursor/rules/`，只有 skill 路径改为本工具目录
        $core = str_replace('.cursor/skills/', $skillsPrefix, $coreRaw);
        $core = str_replace('Cursor Shell', 'IDE/Agent 后台 Shell', $core);
        $core = ensureBanner($core, $banner);

        if ($tool['rulesFormat'] === 'md') {
            $planned[$rulesRel.'/00-core.md'] = $core;
            $planned[$rulesRel.'/01-index.md'] = $indexBody;
        } elseif ($tool['rulesFormat'] === 'codebuddy') {
            $planned[$rulesRel.'/00-core/RULE.mdc'] = $core;
            $planned[$rulesRel.'/01-index/RULE.mdc'] = $indexBody;
        }
    }

    if ($skillsRel !== null) {
        foreach ($skillDirs as $skillDir) {
            $name = basename($skillDir);
            $skillFile = $skillDir.DIRECTORY_SEPARATOR.'SKILL.md';
            if (! is_file($skillFile)) {
                continue;
            }
            $body = str_replace('.cursor/skills/', $skillsPrefix, (string) file_get_contents($skillFile));
            $body = str_replace('Cursor Shell', 'IDE/Agent 后台 Shell', $body);
            $planned[$skillsRel.'/'.$name.'/SKILL.md'] = ensureBanner($body, $banner);

            foreach (rglobFiles($skillDir) as $extra) {
                $relExtra = str_replace(DIRECTORY_SEPARATOR, '/', substr($extra, strlen($skillDir) + 1));
                if ($relExtra === 'SKILL.md' || str_ends_with($relExtra, '/SKILL.md')) {
                    continue;
                }
                $planned[$skillsRel.'/'.$name.'/'.$relExtra] = (string) file_get_contents($extra);
            }
        }
    }
}

$managedPrefixes = [
    '.trae/rules/', '.trae/skills/',
    '.codebuddy/rules/', '.codebuddy/skills/',
    '.qoder/rules/', '.qoder/skills/',
    '.dsh/skills/',
    '.agents/rules/', '.agents/skills/',
    '.claude/skills/',
];

$existing = [];
foreach ($managedPrefixes as $prefix) {
    $abs = $root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, rtrim($prefix, '/'));
    if (! is_dir($abs)) {
        continue;
    }
    foreach (rglobFiles($abs) as $file) {
        $rel = str_replace(DIRECTORY_SEPARATOR, '/', substr($file, strlen($root) + 1));
        $existing[$rel] = true;
    }
}

$toDelete = array_diff_key($existing, $planned);

if ($checkOnly) {
    $mismatches = [];
    foreach ($planned as $rel => $content) {
        $abs = $root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $rel);
        if (! is_file($abs)) {
            $mismatches[] = "missing: {$rel}";
        } elseif ((string) file_get_contents($abs) !== $content) {
            $mismatches[] = "stale: {$rel}";
        }
    }
    foreach (array_keys($toDelete) as $rel) {
        $mismatches[] = "orphan: {$rel}";
    }
    if ($mismatches === []) {
        echo 'OK sync-ai-tooling — '.count($planned)." files in sync\n";
        exit(0);
    }
    fwrite(STDERR, 'OUT OF SYNC ('.count($mismatches)."):\n");
    foreach (array_slice($mismatches, 0, 30) as $line) {
        fwrite(STDERR, "  {$line}\n");
    }
    if (count($mismatches) > 30) {
        fwrite(STDERR, '  ... +'.(count($mismatches) - 30)." more\n");
    }
    fwrite(STDERR, "Run: composer sync-ai\n");
    exit(1);
}

$deleted = 0;
foreach (array_keys($toDelete) as $rel) {
    $abs = $root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $rel);
    if (is_file($abs)) {
        unlink($abs);
        $deleted++;
    }
}

$written = 0;
foreach ($planned as $rel => $content) {
    $abs = $root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $rel);
    $dir = dirname($abs);
    if (! is_dir($dir) && ! mkdir($dir, 0777, true) && ! is_dir($dir)) {
        fwrite(STDERR, "无法创建目录: {$dir}\n");
        exit(1);
    }
    if (is_file($abs) && (string) file_get_contents($abs) === $content) {
        continue;
    }
    file_put_contents($abs, $content);
    $written++;
}

writePointerFiles($root);
pruneEmptyDirs($root, $managedPrefixes);

echo 'Synced '.count($planned)." files (updated {$written}, removed {$deleted})\n";

/** @param list<string> $ruleFiles */
function buildRulesIndex(array $ruleFiles, string $banner): string
{
    $lines = [
        '---',
        'description: 按需规则索引 — 真源位于 .cursor/rules/，触及对应场景再读',
        'alwaysApply: false',
        '---',
        '',
        trim($banner),
        '',
        '# 按需规则索引（不要全部预读）',
        '',
        '代码地图：`docs/ai/INDEX.md`；照抄范例：`docs/ai/RECIPES.md`；验收：`composer verify`。',
        '',
        '| 规则文件 | 何时读 |',
        '|---|---|',
    ];

    foreach ($ruleFiles as $file) {
        $name = basename($file);
        if ($name === '00-core.mdc') {
            continue;
        }
        $head = (string) file_get_contents($file, false, null, 0, 600);
        $desc = preg_match('/^description:\s*(.+)$/m', $head, $m) === 1 ? trim($m[1]) : $name;
        $lines[] = "| `.cursor/rules/{$name}` | {$desc} |";
    }

    return implode("\n", $lines)."\n";
}

function ensureBanner(string $content, string $banner): string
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
# CLAUDE.md

请先遵循根目录 **[AGENTS.md](AGENTS.md)** 与 `.cursor/rules/00-core.mdc`。
代码地图：`docs/ai/INDEX.md`；范例：`docs/ai/RECIPES.md`；验收：`composer verify`。
按需规则只在 `.cursor/rules/`（不复制副本），技能镜像在 `.claude/skills/`。
MD;

    $codebuddy = <<<'MD'
# CODEBUDDY.md

请先遵循根目录 **[AGENTS.md](AGENTS.md)** 与 `.codebuddy/rules/00-core/RULE.mdc`。
代码地图：`docs/ai/INDEX.md`；范例：`docs/ai/RECIPES.md`；验收：`composer verify`。
按需规则真源在 `.cursor/rules/`，技能镜像在 `.codebuddy/skills/`。
MD;

    $copilotDir = $root.DIRECTORY_SEPARATOR.'.github';
    if (! is_dir($copilotDir)) {
        mkdir($copilotDir, 0777, true);
    }

    $copilot = <<<'MD'
# GitHub Copilot — Jalen Filament Starter

Follow `AGENTS.md` and `.cursor/rules/00-core.mdc`.
Code map: `docs/ai/INDEX.md`. Recipes: `docs/ai/RECIPES.md`. Verify: `composer verify`.
Rules live once under `.cursor/rules/` (never copy them elsewhere). No CDN on front (`public/css/front.css`). Admin path comes from `ADMIN_PATH` env. Demo `.env` is intentionally tracked.
MD;

    file_put_contents($root.DIRECTORY_SEPARATOR.'CLAUDE.md', $claude."\n");
    file_put_contents($root.DIRECTORY_SEPARATOR.'CODEBUDDY.md', $codebuddy."\n");
    file_put_contents($copilotDir.DIRECTORY_SEPARATOR.'copilot-instructions.md', $copilot."\n");
}
