<?php

declare(strict_types=1);

namespace App\Support\Forum\Play\Props;

use App\Enums\Forum\ForumPropTarget;

interface PropEffect
{
    public function target(): ForumPropTarget;

    public function isTimed(): bool;

    /** 在事务内生效，返回写入道具日志的说明。 */
    public function apply(PropUsage $usage): string;
}
