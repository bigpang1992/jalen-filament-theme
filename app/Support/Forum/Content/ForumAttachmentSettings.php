<?php

declare(strict_types=1);

namespace App\Support\Forum\Content;

use App\Models\Forum\ForumAttachment;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumBoards;
use App\Support\Forum\ForumSettings;
use Illuminate\Support\Facades\DB;

/** 修改已上传附件的下载条件。已下载过的会员保留原有下载记录，不受影响。 */
final class ForumAttachmentSettings
{
    public static function canEdit(ForumProfile $profile, ForumThread $thread, ForumPost $post): bool
    {
        if ($post->status === ForumThread::DELETED || ! self::canEditInThread($profile, $thread)) {
            return false;
        }
        $board = ForumBoards::find((int) $thread->board_id);

        return $post->isOwnedBy((int) $profile->customer_id) || ($board !== null && ForumAccess::isModerator($profile, $board));
    }

    public static function canEditInThread(ForumProfile $profile, ForumThread $thread): bool
    {
        if (! ForumSettings::bool('attachment_enabled') || $profile->effectiveStatus() !== ForumProfile::ACTIVE || $thread->status === ForumThread::DELETED) {
            return false;
        }
        $board = ForumBoards::find((int) $thread->board_id);
        if (! $board) {
            return false;
        }
        if (ForumAccess::isModerator($profile, $board)) {
            return true;
        }

        return ! $thread->is_closed
            && ForumAccess::canViewBoard($profile, $board)
            && ForumAccess::groupAllows($profile, ForumAccess::ATTACH)
            && ForumAccess::canReadBody($profile, $thread);
    }

    public static function maxExp(ForumProfile $profile, ForumThread $thread): int
    {
        $board = ForumBoards::find((int) $thread->board_id);
        if ($board && ForumAccess::isModerator($profile, $board)) {
            return ForumContentInput::EXP_MAX;
        }

        return min(ForumContentInput::EXP_MAX, max(0, (int) $profile->exp));
    }

    /** $actor 为空表示后台管理员操作。 */
    public static function update(ForumAttachment $attachment, int $cost, int $minExp, ?ForumProfile $actor = null): ForumAttachment
    {
        return DB::transaction(function () use ($attachment, $cost, $minExp, $actor): ForumAttachment {
            $thread = ForumThread::query()->lockForUpdate()->find($attachment->thread_id) ?? ForumAccess::deny('not_found');
            $post = ForumPost::query()->find($attachment->post_id) ?? ForumAccess::deny('not_found');
            $locked = ForumAttachment::query()->lockForUpdate()->find($attachment->id)
                ?? ForumAccess::fail('forum_content.error_attachment_missing');

            $expCap = ForumContentInput::EXP_MAX;
            if ($actor) {
                $actor = ForumProfile::query()->with('group')->find($actor->id) ?? ForumAccess::deny('no_permission');
                if (! self::canEdit($actor, $thread, $post)) {
                    ForumAccess::deny('no_permission');
                }
                $expCap = self::maxExp($actor, $thread);
            }

            $costCap = ForumSettings::int('attachment_max_cost');
            if ($cost < 0 || $cost > max($costCap, (int) $locked->credit_cost)) {
                ForumAccess::fail('forum_content.error_attachment_cost', ['n' => $costCap]);
            }
            if ($minExp < 0 || $minExp > max($expCap, (int) $locked->min_exp)) {
                ForumAccess::fail('forum_content.error_attachment_exp', ['n' => $expCap]);
            }
            $locked->forceFill(['credit_cost' => $cost, 'min_exp' => $minExp])->save();

            return $locked;
        });
    }
}
