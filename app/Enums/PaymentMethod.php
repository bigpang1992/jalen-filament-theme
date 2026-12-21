<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PaymentMethod: string implements HasLabel
{
    case CreditCard = 'credit_card';

    case BankTransfer = 'bank_transfer';

    case Paypal = 'paypal';

    case ApplePay = 'apple_pay';

    case GooglePay = 'google_pay';

    case CashOnDelivery = 'cash_on_delivery';

    case DemoOnline = 'demo_online';

    case Wallet = 'wallet';

    public function getLabel(): string
    {
        return __('admin.enums.payment_method.'.$this->value);
    }
}
