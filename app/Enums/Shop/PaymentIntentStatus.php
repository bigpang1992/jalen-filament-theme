<?php

declare(strict_types=1);

namespace App\Enums\Shop;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PaymentIntentStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Cancelled = 'cancelled';
    /** 已收到款项但订单已取消或已由其它通道支付，等待人工退款。 */
    case Unapplied = 'unapplied';
    /** 迟到的款项已自动转入会员钱包。 */
    case Credited = 'credited';
    /** 迟到的款项已由管理员退回。 */
    case Refunded = 'refunded';

    /** @return list<string> */
    public static function late(): array
    {
        return [self::Unapplied->value, self::Credited->value, self::Refunded->value];
    }

    public function getLabel(): string
    {
        return (string) __('forum_common.payment_'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Unapplied => 'danger',
            self::Credited => 'info',
            self::Refunded, self::Paid => 'success',
            default => 'gray',
        };
    }
}
