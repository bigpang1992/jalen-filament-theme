<?php

declare(strict_types=1);

namespace App\Support\Forum\Content;

use App\Models\Forum\ForumAttachment;
use App\Models\Forum\ForumAttachmentDownload;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumBoards;
use App\Support\Forum\ForumCounters;
use App\Support\Forum\ForumRewards;
use App\Support\Forum\ForumSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class ForumAttachmentDownloads
{
    public static function isVisible(ForumAttachment $attachment, ForumProfile $profile): bool
    {
        $thread = $attachment->thread;
        $post = $attachment->post;
        if (! $thread || ! $post || $post->status === ForumThread::DELETED || (int) $post->thread_id !== (int) $thread->id) {
            return false;
        }
        if (! ForumAccess::canOpenThread($profile, $thread) || ! ForumAccess::canReadBody($profile, $thread)) {
            return false;
        }

        return self::canSeePost($post, $thread, $profile);
    }

    public static function isPrivileged(ForumAttachment $attachment, ForumProfile $profile): bool
    {
        if ($attachment->isOwnedBy((int) $profile->customer_id)) {
            return true;
        }
        $board = ForumBoards::find((int) $attachment->thread->board_id);

        return $board !== null && ForumAccess::isModerator($profile, $board);
    }

    /** 校验下载资格并完成一次性扣费，返回可下载的附件。 */
    public static function acquire(ForumAttachment $attachment, ForumProfile $profile, ?int $expectedCost = null): ForumAttachment
    {
        if (! ForumSettings::bool('attachment_enabled')) {
            ForumAccess::fail('forum_content.error_attachment_disabled');
        }
        if ($profile->isBanned()) {
            ForumAccess::deny('banned');
        }
        if (! self::isVisible($attachment, $profile)) {
            ForumAccess::deny('not_found');
        }
        $path = (string) $attachment->path;
        if (! ForumAttachmentFile::isStoredPath($path) || ! Storage::disk(ForumAttachmentFile::DISK)->exists($path)) {
            ForumAccess::fail('forum_content.error_attachment_missing');
        }

        $privileged = self::isPrivileged($attachment, $profile);
        DB::transaction(function () use ($attachment, $profile, $privileged, $expectedCost): void {
            $locked = ForumAttachment::query()->with(['thread', 'post'])->lockForUpdate()->find($attachment->id)
                ?? ForumAccess::fail('forum_content.error_attachment_missing');
            if (! self::isVisible($locked, $profile)) {
                ForumAccess::deny('not_found');
            }
            $customerId = (int) $profile->customer_id;
            if (ForumAttachmentDownload::query()->where('attachment_id', $locked->id)->where('customer_id', $customerId)->exists()) {
                return;
            }
            if (! $privileged && (int) $profile->exp < $locked->min_exp) {
                ForumAccess::fail('forum_content.error_download_exp', ['n' => $locked->min_exp]);
            }
            $cost = $privileged ? 0 : (int) $locked->credit_cost;
            if ($expectedCost !== null && $cost > $expectedCost) {
                ForumAccess::fail('forum_common.attachment_cost_changed', ['n' => $cost]);
            }
            $now = now();
            $inserted = ForumAttachmentDownload::query()->insertOrIgnore([
                'attachment_id' => $locked->id,
                'customer_id' => $customerId,
                'credits' => $cost,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            if ($inserted === 0) {
                return;
            }
            if ($cost > 0) {
                $share = intdiv($cost * ForumSettings::int('attachment_author_percent'), 100);
                ForumRewards::transfer($customerId, (int) $locked->customer_id, $cost, ForumRewards::ATTACHMENT, 'attachment:'.$locked->id.':'.$customerId, $share);
            }
            ForumCounters::bump(ForumAttachment::query()->whereKey($locked->id), 'downloads', 1);
        });

        return $attachment;
    }

    /**
     * @param  list<int>  $attachmentIds
     * @return list<int>
     */
    public static function acquiredIds(int $customerId, array $attachmentIds): array
    {
        if ($attachmentIds === []) {
            return [];
        }

        return ForumAttachmentDownload::query()
            ->where('customer_id', $customerId)
            ->whereIn('attachment_id', $attachmentIds)
            ->pluck('attachment_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    private static function canSeePost(ForumPost $post, ForumThread $thread, ForumProfile $profile): bool
    {
        if ($post->isPublished() || $post->isOwnedBy((int) $profile->customer_id)) {
            return true;
        }
        $board = ForumBoards::find((int) $thread->board_id);

        return $post->status === ForumThread::PENDING && $board !== null && ForumAccess::isModerator($profile, $board);
    }
}
