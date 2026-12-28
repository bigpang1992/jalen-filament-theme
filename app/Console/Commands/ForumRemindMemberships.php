<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\AppModules;
use App\Support\Forum\ForumMemberships;
use Illuminate\Console\Command;

class ForumRemindMemberships extends Command
{
    protected $signature = 'forum:remind-memberships';

    protected $description = '提醒会员即将到期的论坛会员';

    public function handle(): int
    {
        if (AppModules::hasForum()) {
            $this->info('已提醒会员：'.ForumMemberships::remindExpiring());
        }

        return self::SUCCESS;
    }
}
