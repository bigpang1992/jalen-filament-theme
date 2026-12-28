<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Forum\Content\ForumProtectedImages;
use Illuminate\Console\Command;

class ForumProtectImages extends Command
{
    protected $signature = 'forum:protect-images';

    protected $description = '把受保护主题中的公开图片转为私有论坛图片';

    public function handle(): int
    {
        $this->info('已检查帖子：'.ForumProtectedImages::backfill());

        return self::SUCCESS;
    }
}
