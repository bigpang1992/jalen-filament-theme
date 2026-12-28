<?php

declare(strict_types=1);

namespace App\Support\Forum\Play\Medals;

use App\Models\Forum\ForumProfile;

interface MedalCondition
{
    /** 返回会员当前的指标值，达到勋章阈值即授予。 */
    public function measure(ForumProfile $profile): int;
}
