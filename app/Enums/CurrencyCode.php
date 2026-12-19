<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CurrencyCode: string implements HasLabel
{
    case Usd = 'usd';

    case Eur = 'eur';

    case Gbp = 'gbp';

    case Cad = 'cad';

    case Aud = 'aud';

    case Jpy = 'jpy';

    case Brl = 'brl';

    case Inr = 'inr';

    case Cny = 'cny';

    public function getLabel(): string
    {
        return __('admin.enums.currency.'.$this->value);
    }
}
