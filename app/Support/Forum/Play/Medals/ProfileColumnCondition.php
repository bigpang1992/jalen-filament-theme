<?php

declare(strict_types=1);

namespace App\Support\Forum\Play\Medals;

use App\Models\Forum\ForumProfile;

final readonly class ProfileColumnCondition implements MedalCondition
{
    public function __construct(private string $column) {}

    public function measure(ForumProfile $profile): int
    {
        return (int) $profile->getAttribute($this->column);
    }
}
