<?php

declare(strict_types=1);

namespace App\Support\Forum;

final readonly class ForumThreadInput
{
    /** @param  list<string>  $pollOptions */
    public function __construct(
        public string $title,
        public string $body,
        public ?int $typeId = null,
        public float $price = 0.0,
        public ?string $preview = null,
        public ?int $productId = null,
        public array $pollOptions = [],
        public ?ForumComposeExtras $extras = null,
    ) {}
}
