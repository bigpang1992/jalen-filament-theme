<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Distribution\DistributionCommissionService;
use Illuminate\Console\Command;

final class DistributionSettleCommand extends Command
{
    protected $signature = 'distribution:settle';

    protected $description = '结算已过退货冻结期的纯商城分销待结算佣金';

    public function handle(): int
    {
        $count = DistributionCommissionService::settleDue();
        $this->info("Settled {$count} distribution commission(s).");

        return self::SUCCESS;
    }
}
