<?php

namespace Jalen\FilamentTheme\Foundation\Commands;

use Illuminate\Console\Command;
use Jalen\FilamentTheme\Support\EnsuresPublicAssets;

class CheckPublicAssetsCommand extends Command
{
    protected $signature = 'jalen:assets:check';

    protected $description = '校验包内 CSS/JS/图片与 public 是否一致（sha256）';

    public function handle(): int
    {
        $issues = EnsuresPublicAssets::mismatches();

        if ($issues === []) {
            $this->info('静态资源与 public 一致。');

            return self::SUCCESS;
        }

        foreach ($issues as $issue) {
            $this->error($issue);
        }

        $this->error('共 '.count($issues).' 处不一致。');

        return self::FAILURE;
    }
}
