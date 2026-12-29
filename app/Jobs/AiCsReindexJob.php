<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Support\AiCs\AiCsLiveIndex;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class AiCsReindexJob implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        AiCsLiveIndex::rebuild();
        AiCsLiveIndex::markFresh();
    }
}
