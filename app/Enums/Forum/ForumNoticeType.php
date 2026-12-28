<?php

declare(strict_types=1);

namespace App\Enums\Forum;

/** 新增通知类型时在此登记，并补 front.forum.notice_{value} 文案。 */
enum ForumNoticeType: string
{
    case Reply = 'reply';
    case Quote = 'quote';
    case Like = 'like';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Digest = 'digest';
    case Moderated = 'moderated';
    case Purchased = 'purchased';
    case Mention = 'mention';
    case Follow = 'follow';
    case Rated = 'rated';
    case Bounty = 'bounty';
    case Medal = 'medal';
    case Attachment = 'attachment';
    case MembershipExpiring = 'membership_expiring';
    case DeliveryFailed = 'delivery_failed';
    case PaymentCredited = 'payment_credited';
    case PaymentRefundPending = 'payment_refund_pending';
    case PaymentRefunded = 'payment_refunded';

    public function labelKey(): string
    {
        return match ($this) {
            self::PaymentCredited, self::PaymentRefundPending, self::PaymentRefunded => 'forum_common.notice_'.$this->value,
            default => 'front.forum.notice_'.$this->value,
        };
    }

    /** 系统与交易类通知不允许关闭。 */
    public function isOptional(): bool
    {
        return match ($this) {
            self::Reply, self::Quote, self::Like, self::Mention, self::Follow, self::Rated, self::Attachment, self::Medal => true,
            default => false,
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $type): string => $type->value, self::cases());
    }

    /** @return list<string> */
    public static function optional(): array
    {
        return array_values(array_map(fn (self $type): string => $type->value, array_filter(self::cases(), fn (self $type): bool => $type->isOptional())));
    }
}
