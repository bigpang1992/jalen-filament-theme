<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CountryCode: string implements HasLabel
{
    case Us = 'us';

    case Gb = 'gb';

    case De = 'de';

    case Fr = 'fr';

    case Ca = 'ca';

    case Au = 'au';

    case Nl = 'nl';

    case Br = 'br';

    case Jp = 'jp';

    case In = 'in';

    case Cn = 'cn';

    public function getLabel(): string
    {
        return __('admin.enums.country.'.$this->value);
    }
}
