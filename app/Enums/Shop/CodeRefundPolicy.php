<?php

declare(strict_types=1);

namespace App\Enums\Shop;

use App\Support\Forum\ForumSettings;
use Filament\Support\Contracts\HasLabel;

enum CodeRefundPolicy: string implements HasLabel
{
    case Void = ForumSettings::CODE_VOID;
    case Restock = ForumSettings::CODE_RESTOCK;

    public function getLabel(): string
    {
        return (string) __('forum_commerce.code_policy_'.$this->value);
    }

    public static function global(): self
    {
        return self::tryFrom(ForumSettings::string('code_refund_policy')) ?? self::Void;
    }

    public static function resolve(?string $override): self
    {
        return self::tryFrom((string) $override) ?? self::global();
    }
}
