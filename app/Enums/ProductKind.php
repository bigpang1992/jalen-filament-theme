<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ProductKind: string implements HasLabel
{
    case Physical = 'physical';

    case Virtual = 'virtual';

    case Membership = 'membership';

    case PaidThread = 'paid_thread';

    public function getLabel(): string
    {
        return __('admin.forum.kind_'.$this->value);
    }

    public function isDigital(): bool
    {
        return $this !== self::Physical;
    }
}
