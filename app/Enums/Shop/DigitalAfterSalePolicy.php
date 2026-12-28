<?php

declare(strict_types=1);

namespace App\Enums\Shop;

use App\Support\Forum\ForumSettings;
use Filament\Support\Contracts\HasLabel;

enum DigitalAfterSalePolicy: string implements HasLabel
{
    case None = ForumSettings::AFTER_SALE_NONE;
    case Unviewed = ForumSettings::AFTER_SALE_UNVIEWED;
    case Review = ForumSettings::AFTER_SALE_REVIEW;

    public function getLabel(): string
    {
        return (string) __('forum_commerce.after_sale_policy_'.$this->value);
    }

    public static function current(): self
    {
        return self::tryFrom(ForumSettings::string('digital_after_sale')) ?? self::Unviewed;
    }
}
