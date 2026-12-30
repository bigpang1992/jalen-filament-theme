<?php

declare(strict_types=1);

namespace App\Support\Forum\Content;

use App\Exceptions\ForumMediaException;
use App\Models\Forum\ForumAttachment;
use App\Models\Forum\ForumAttachmentDownload;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumComposeExtras;
use App\Support\Forum\ForumSettings;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

final class ForumAttachments
{
    public static function isEnabled(): bool
    {
        return ForumSettings::bool('attachment_enabled') && ForumSettings::int('attachment_max_files') > 0;
    }

    public static function canAttach(ForumProfile $profile): bool
    {
        return self::isEnabled() && ForumAccess::can($profile, ForumAccess::ATTACH);
    }

    /** 在发帖事务内同步该楼层的附件。 */
    public static function sync(ForumProfile $profile, ForumThread $thread, ForumPost $post, ForumComposeExtras $extras): void
    {
        if ($extras->attachments === [] && $extras->removeAttachments === []) {
            return;
        }
        $customerId = (int) $profile->customer_id;
        if (! $post->isOwnedBy($customerId)) {
            ForumAccess::deny('no_permission');
        }

        $existing = ForumAttachment::query()->where('post_id', $post->id)->where('customer_id', $customerId)->get(['id', 'path']);
        $removed = $existing->whereIn('id', $extras->removeAttachments);
        $files = $extras->attachments;

        if ($files !== []) {
            self::assertCanAdd($profile, count($files) + $existing->count() - $removed->count(), $extras);
        }
        $inspected = array_map(ForumAttachmentFile::inspect(...), $files);

        if ($removed->isNotEmpty()) {
            ForumAttachment::query()->whereKey($removed->modelKeys())->orderBy('id')->lockForUpdate()->pluck('id');
            if (ForumAttachmentDownload::query()->whereIn('attachment_id', $removed->modelKeys())->where('credits', '>', 0)->exists()) {
                ForumAccess::fail('forum_common.attachment_sold');
            }
            ForumAttachment::query()->whereKey($removed->modelKeys())->delete();
            ForumFileCleanup::afterCommit(ForumAttachmentFile::DISK, $removed->pluck('path')->values()->all());
        }
        if ($inspected !== []) {
            self::store($customerId, $post, $inspected, $extras);
        }
        self::syncThreadFlag($thread);
    }

    public static function delete(ForumAttachment $attachment): void
    {
        DB::transaction(function () use ($attachment): void {
            $thread = ForumThread::query()->lockForUpdate()->find($attachment->thread_id);
            $locked = ForumAttachment::query()->lockForUpdate()->find($attachment->id);
            if (! $locked) {
                return;
            }
            $locked->delete();
            ForumFileCleanup::afterCommit(ForumAttachmentFile::DISK, [(string) $locked->path]);
            if ($thread) {
                self::syncThreadFlag($thread);
            }
        });
    }

    public static function purgeFor(ForumThread $thread, ForumPost $post): void
    {
        $query = ForumAttachment::query()->where($post->is_first ? 'thread_id' : 'post_id', $post->is_first ? $thread->id : $post->id);
        $paths = (clone $query)->pluck('path')->map(fn ($path): string => (string) $path)->all();
        if ($paths === []) {
            return;
        }
        $query->delete();
        ForumFileCleanup::afterCommit(ForumAttachmentFile::DISK, $paths);
    }

    public static function syncThreadFlag(ForumThread $thread): void
    {
        $has = ForumAttachment::query()
            ->where('thread_id', $thread->id)
            ->whereHas('post', fn ($query) => $query->where('status', '!=', ForumThread::DELETED))
            ->exists();
        if ((bool) $thread->has_attachment !== $has) {
            $thread->forceFill(['has_attachment' => $has])->save();
        }
    }

    /** @return Collection<int, ForumAttachment> */
    public static function forPost(int $postId): Collection
    {
        return ForumAttachment::query()->where('post_id', $postId)->orderBy('id')->get();
    }

    private static function assertCanAdd(ForumProfile $profile, int $total, ForumComposeExtras $extras): void
    {
        if (! self::isEnabled()) {
            ForumAccess::fail('forum_content.error_attachment_disabled');
        }
        ForumAccess::authorize($profile, ForumAccess::ATTACH);
        $max = ForumSettings::int('attachment_max_files');
        if ($total > $max) {
            ForumAccess::fail('forum_content.error_attachment_limit', ['n' => $max]);
        }
        $maxCost = ForumSettings::int('attachment_max_cost');
        if ($extras->attachmentCost < 0 || $extras->attachmentCost > $maxCost) {
            ForumAccess::fail('forum_content.error_attachment_cost', ['n' => $maxCost]);
        }
        if ($extras->attachmentMinExp < 0 || $extras->attachmentMinExp > (int) $profile->exp) {
            ForumAccess::fail('forum_content.error_attachment_exp', ['n' => (int) $profile->exp]);
        }
    }

    /** @param  list<ForumAttachmentFile>  $files */
    private static function store(int $customerId, ForumPost $post, array $files, ForumComposeExtras $extras): void
    {
        $disk = Storage::disk(ForumAttachmentFile::DISK);
        $now = now();
        $rows = [];
        $written = [];
        try {
            foreach ($files as $file) {
                $path = ForumAttachmentFile::randomPath();
                $stream = fopen($file->source, 'rb');
                if ($stream === false) {
                    throw new ForumMediaException('forum_attachment_unreadable', 422, 'forum attachment unreadable');
                }
                $ok = $disk->writeStream($path, $stream);
                if (is_resource($stream)) {
                    fclose($stream);
                }
                $written[] = $path;
                if (! $ok) {
                    throw new ForumMediaException('forum_attachment_write_failed', 500, 'forum attachment write failed');
                }
                $rows[] = [
                    'thread_id' => $post->thread_id,
                    'post_id' => $post->id,
                    'customer_id' => $customerId,
                    'name' => $file->name,
                    'path' => $path,
                    'mime' => $file->mime,
                    'size' => $file->size,
                    'min_exp' => $extras->attachmentMinExp,
                    'credit_cost' => $extras->attachmentCost,
                    'downloads' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            ForumAttachment::query()->insert($rows);
        } catch (Throwable $e) {
            $disk->delete($written);
            report($e);
            ForumAccess::fail('forum_content.error_attachment_invalid');
        }
        ForumFileCleanup::onRollback(ForumAttachmentFile::DISK, $written);
    }
}
