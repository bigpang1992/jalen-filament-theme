<?php

declare(strict_types=1);

namespace App\Support\Forum\Content;

use Illuminate\Database\DatabaseTransactionsManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class ForumFileCleanup
{
    /** @param  list<string>  $paths */
    public static function onRollback(string $disk, array $paths): void
    {
        if ($paths === []) {
            return;
        }
        /** @var DatabaseTransactionsManager $transactions */
        $transactions = app('db.transactions');
        $transactions->addCallbackForRollback(static fn () => Storage::disk($disk)->delete($paths));
    }

    /** @param  list<string>  $paths */
    public static function afterCommit(string $disk, array $paths): void
    {
        if ($paths === []) {
            return;
        }
        DB::afterCommit(static fn () => Storage::disk($disk)->delete($paths));
    }
}
