<?php

namespace Jalen\FilamentTheme\Foundation\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Jalen\FilamentTheme\Foundation\Support\FilamentDocsCatalog;
use Throwable;

/**
 * 同步 Filament 5.x 离线文档到 docs/filament/5.x。
 *
 * 优先拉取官方 llms.txt 与对应 .md；网络失败时保留仓库内最小 overview 桩，保证后台文档页可打开。
 */
class SyncFilamentDocsCommand extends Command
{
    protected $signature = 'filament:docs:sync
                            {--force : 覆盖已存在的本地文档}
                            {--limit=0 : 最多下载正文篇数（0=全部）}';

    protected $description = '同步 Filament 5.x 离线文档到 docs/filament/5.x';

    public function handle(): int
    {
        $root = FilamentDocsCatalog::rootPath();
        File::ensureDirectoryExists($root);

        $indexUrl = 'https://filamentphp.com/docs/5.x/llms.txt';
        $this->info('拉取索引：'.$indexUrl);

        try {
            $response = Http::timeout(30)->get($indexUrl);
            if (! $response->successful()) {
                throw new \RuntimeException('HTTP '.$response->status());
            }
            $indexBody = $response->body();
        } catch (Throwable $e) {
            $this->warn('无法下载官方索引：'.$e->getMessage());
            $this->ensureMinimalStub($root);
            $this->comment('已保留/写入最小 overview 桩。后台文档页可打开；网络恢复后请重跑本命令。');

            return self::SUCCESS;
        }

        $indexPath = FilamentDocsCatalog::indexPath();
        if (! is_file($indexPath) || $this->option('force')) {
            File::put($indexPath, $indexBody);
            $this->line('已写入 llms.txt');
        }

        $pages = [];
        foreach (preg_split('/\R/', $indexBody) ?: [] as $line) {
            if (! preg_match('/^\- \[([^\]]+)\]\((https:\/\/filamentphp\.com\/docs\/5\.x\/([^)]+)\.md)\)$/', trim($line), $m)) {
                continue;
            }
            $pages[] = [
                'title' => $m[1],
                'url' => $m[2],
                'path' => FilamentDocsCatalog::normalizePath($m[3]),
            ];
        }

        $limit = (int) $this->option('limit');
        if ($limit > 0) {
            $pages = array_slice($pages, 0, $limit);
        }

        $bar = $this->output->createProgressBar(count($pages));
        $bar->start();
        $ok = 0;
        $skip = 0;
        $fail = 0;

        foreach ($pages as $page) {
            $target = FilamentDocsCatalog::absolutePath($page['path']);
            File::ensureDirectoryExists(dirname($target));

            if (is_file($target) && ! $this->option('force')) {
                $skip++;
                $bar->advance();

                continue;
            }

            try {
                $doc = Http::timeout(30)->get($page['url']);
                if (! $doc->successful()) {
                    throw new \RuntimeException('HTTP '.$doc->status());
                }
                File::put($target, $doc->body());
                $ok++;
            } catch (Throwable $e) {
                $fail++;
                $this->newLine();
                $this->warn('失败 '.$page['path'].'：'.$e->getMessage());
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        $this->info("完成：下载 {$ok}，跳过 {$skip}，失败 {$fail}。根目录：{$root}");

        if ($ok === 0 && $skip === 0) {
            $this->ensureMinimalStub($root);
        }

        return self::SUCCESS;
    }

    private function ensureMinimalStub(string $root): void
    {
        $indexPath = $root.DIRECTORY_SEPARATOR.'llms.txt';
        $overviewRel = 'introduction/overview';
        $overviewPath = $root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $overviewRel).'.md';

        if (! is_file($indexPath)) {
            File::put($indexPath, "- [Overview](https://filamentphp.com/docs/5.x/{$overviewRel}.md)\n");
        }

        File::ensureDirectoryExists(dirname($overviewPath));
        if (! is_file($overviewPath)) {
            File::put($overviewPath, <<<'MD'
# Overview

这是仓库内置的 **Filament 5.x** 文档最小桩，用于开箱预览后台「Filament 文档」页。

完整离线文档请在项目根执行：

```bash
php artisan filament:docs:sync
```

官方在线文档：<https://filamentphp.com/docs/5.x>
MD);
        }
    }
}
