<?php

declare(strict_types=1);

namespace App\Enums\Shop;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum DeliveryStatus: string implements HasColor, HasLabel
{
    case Delivered = 'delivered';
    case Failed = 'failed';

    public function getLabel(): string
    {
        return (string) __('forum_commerce.delivery_'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Delivered => 'success',
            self::Failed => 'danger',
        };
    }
}
