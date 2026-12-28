<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Shop\ShopOrderTimeout;
use Illuminate\Console\Command;

class ForumCancelExpiredOrders extends Command
{
    protected $signature = 'forum:cancel-expired-orders';

    protected $description = '取消论坛商城中超时未支付的订单';

    public function handle(): int
    {
        $this->info('已取消订单：'.ShopOrderTimeout::cancelExpired());

        return self::SUCCESS;
    }
}
