<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\AppModules;
use App\Support\Shop\ShopFulfillment;
use Illuminate\Console\Command;

class ForumRetryDeliveries extends Command
{
    protected $signature = 'forum:retry-deliveries';

    protected $description = '重试论坛商城中交付失败的数字商品';

    public function handle(): int
    {
        if (AppModules::hasForum()) {
            $this->info('重试成功：'.ShopFulfillment::retryFailed());
        }

        return self::SUCCESS;
    }
}
