<?php

declare(strict_types=1);

namespace App\Support\Forum;

final readonly class ForumActor
{
    public function __construct(
        public ?int $customerId = null,
        public ?int $adminId = null,
    ) {}
}
