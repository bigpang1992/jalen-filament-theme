<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Distribution\MemberLevelService;
use Illuminate\Console\Command;

final class DistributionReconcileLevelsCommand extends Command
{
    protected $signature = 'distribution:reconcile-levels';

    protected $description = '核对并更新到期的商城会员等级（保级/降级）';

    public function handle(): int
    {
        $count = MemberLevelService::reconcileExpiredLevels();
        $this->info("Reconciled {$count} expired member level(s).");

        return self::SUCCESS;
    }
}
