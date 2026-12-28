<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\AppModules;
use App\Support\Forum\ForumImageJanitor;
use Illuminate\Console\Command;

class ForumPruneImages extends Command
{
    protected $signature = 'forum:prune-images';

    protected $description = '清理未被引用的论坛图片';

    public function handle(): int
    {
        if (AppModules::hasForum()) {
            $this->info('已清理图片：'.ForumImageJanitor::prune());
        }

        return self::SUCCESS;
    }
}
