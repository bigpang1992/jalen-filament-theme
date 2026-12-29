<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\AiCs\AiCsGate;
use App\Support\AiCs\AiCsLiveIndex;
use Illuminate\Console\Command;

class AiCsReindexCommand extends Command
{
    protected $signature = 'ai-cs:reindex';

    protected $description = '重建智能客服公开资料索引';

    public function handle(): int
    {
        if (! AiCsGate::kindAllows() || ! AiCsGate::tablesReady()) {
            $this->info('当前站点未开放智能客服，跳过索引。');

            return self::SUCCESS;
        }

        AiCsLiveIndex::rebuild();
        AiCsLiveIndex::markFresh();
        $this->info('智能客服索引已重建。');

        return self::SUCCESS;
    }
}
