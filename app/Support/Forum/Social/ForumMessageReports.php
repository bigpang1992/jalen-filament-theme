<?php

declare(strict_types=1);

namespace App\Support\Forum\Social;

use App\Enums\Forum\ForumMessageReportStatus;
use App\Models\Forum\ForumConversation;
use App\Models\Forum\ForumConversationMember;
use App\Models\Forum\ForumMessage;
use App\Models\Forum\ForumMessageReport;
use App\Models\Forum\ForumProfile;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumCounters;
use Illuminate\Support\Facades\DB;

final class ForumMessageReports
{
    public const SANCTIONS = [ForumProfile::MUTED, ForumProfile::BANNED];

    public static function report(ForumProfile $reporter, int $messageId, string $reason): void
    {
        ForumSocialMembers::assertNotBanned($reporter);
        $reporterId = (int) $reporter->customer_id;
        $message = ForumMessage::query()->find($messageId);
        $member = $message ? ForumConversationMember::query()
            ->where('conversation_id', $message->conversation_id)
            ->where('customer_id', $reporterId)
            ->first() : null;

        if (! $message || ! $member || $message->sender_id !== $member->peer_id
            || $message->isRemoved() || (int) $message->id <= $member->cleared_before_id) {
            ForumAccess::fail('forum_social.error_message_missing');
        }

        $reason = trim(mb_substr($reason, 0, 255));
        if ($reason === '') {
            ForumAccess::fail('forum_social.error_reason_required');
        }

        $created = ForumSocialMembers::insertOnce(ForumMessageReport::class, [
            'message_id' => $message->id,
            'customer_id' => $reporterId,
            'reason' => $reason,
            'status' => ForumMessageReportStatus::Pending->value,
        ]);
        if (! $created) {
            ForumAccess::fail('forum_social.error_reported');
        }
    }

    public static function resolve(ForumMessageReport $report, bool $removeMessage, ?string $sanction, int $days, ?string $note): bool
    {
        if ($sanction !== null && ! in_array($sanction, self::SANCTIONS, true)) {
            ForumAccess::fail('forum_social.error_invalid_sanction');
        }

        return DB::transaction(function () use ($report, $removeMessage, $sanction, $days, $note): bool {
            $locked = self::lockPending($report);
            if (! $locked) {
                return false;
            }
            $message = ForumMessage::query()->find($locked->message_id);
            if ($message && $sanction !== null) {
                self::sanction($message->sender_id, $sanction, $days);
            }
            if ($message && $removeMessage) {
                self::removeMessage($message);
            }
            self::close($locked, ForumMessageReportStatus::Resolved, $note);

            return true;
        });
    }

    public static function dismiss(ForumMessageReport $report, ?string $note): bool
    {
        return DB::transaction(function () use ($report, $note): bool {
            $locked = self::lockPending($report);
            if (! $locked) {
                return false;
            }
            self::close($locked, ForumMessageReportStatus::Rejected, $note);

            return true;
        });
    }

    private static function lockPending(ForumMessageReport $report): ?ForumMessageReport
    {
        $locked = ForumMessageReport::query()->lockForUpdate()->find($report->id);

        return $locked?->isPending() ? $locked : null;
    }

    private static function close(ForumMessageReport $report, ForumMessageReportStatus $status, ?string $note): void
    {
        $note = trim(mb_substr((string) $note, 0, 255));
        $report->forceFill(['status' => $status, 'note' => $note !== '' ? $note : null])->save();
    }

    private static function removeMessage(ForumMessage $message): void
    {
        ForumConversation::query()->lockForUpdate()->find($message->conversation_id);
        $fresh = ForumMessage::query()->lockForUpdate()->find($message->id);
        if (! $fresh || $fresh->isRemoved()) {
            return;
        }
        if ($fresh->read_at === null) {
            ForumCounters::bump(
                ForumConversationMember::query()->where('conversation_id', $fresh->conversation_id)->where('peer_id', $fresh->sender_id),
                'unread_count',
                -1,
            );
        }
        $fresh->forceFill(['removed_at' => now(), 'read_at' => $fresh->read_at ?? now()])->save();
    }

    private static function sanction(int $customerId, string $status, int $days): void
    {
        $profile = ForumProfile::query()->where('customer_id', $customerId)->lockForUpdate()->first();
        if (! $profile || ($profile->isBanned() && $status === ForumProfile::MUTED)) {
            return;
        }
        $profile->forceFill([
            'status' => $status,
            'status_until' => $days > 0 ? now()->addDays($days) : null,
        ])->save();
    }
}
