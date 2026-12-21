<?php

namespace App\Support;

use ArrayObject;
use Illuminate\Support\Facades\Schema;

/**
 * 同请求内记住 Schema::hasTable，避免反复打 information_schema。
 * 只缓存「表已存在」：测试 migrate 前的 false 不能记住，否则迁移后仍会跳过查询。
 */
final class TableExists
{
    public static function has(string $table): bool
    {
        $memo = once(fn (): ArrayObject => new ArrayObject());
        if ($memo->offsetExists($table)) {
            return true;
        }

        try {
            $exists = Schema::hasTable($table);
        } catch (\Throwable) {
            $exists = false;
        }

        if ($exists) {
            $memo[$table] = true;
        }

        return $exists;
    }

    public static function flush(): void
    {
        once(fn (): ArrayObject => new ArrayObject())->exchangeArray([]);
    }
}
