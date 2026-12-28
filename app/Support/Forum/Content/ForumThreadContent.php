<?php

declare(strict_types=1);

namespace App\Support\Forum\Content;

use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Models\Forum\ForumThreadPurchase;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumComposeExtras;
use App\Support\Forum\ForumContent;
use App\Support\Forum\ForumImages;
use App\Support\Forum\ForumPosting;
use App\Support\Forum\ForumSettings;

/** 主题级内容设置：阅读权限、预览、标签、草稿与回复图片加固。 */
final class ForumThreadContent
{
    /** @var array<int, bool> 同一事务内 beforeEdit 记下的编辑前保护状态 */
    private static array $protectedBefore = [];

    public static function remember(ForumThread $thread): void
    {
        self::$protectedBefore[(int) $thread->id] = ForumPosting::isProtected($thread->isPaid(), (int) $thread->read_exp);
    }

    public static function save(ForumProfile $profile, ForumThread $thread, ForumPost $post, ForumComposeExtras $extras, bool $created): void
    {
        $id = (int) $thread->id;
        $wasProtected = self::$protectedBefore[$id] ?? false;
        unset(self::$protectedBefore[$id]);

        self::applyReadExp($profile, $thread, $extras->readExp);
        self::cleanPreview($thread);
        if ((int) $thread->read_exp > 0) {
            $thread->excerpt = '';
        }
        if ($thread->isDirty()) {
            $previewChanged = $thread->isDirty('preview');
            $thread->save();
            if ($previewChanged) {
                ForumImages::syncPreview($thread);
            }
        }

        if ($extras->tags !== null) {
            ForumTags::sync($thread, $extras->tags);
        }
        if ($created && $extras->draftId !== null) {
            ForumDrafts::consume($profile, $extras->draftId);
        }

        if (! $created && ! $wasProtected && ForumPosting::isProtected($thread->isPaid(), (int) $thread->read_exp)) {
            self::ensureProtected($profile, $post);
            ForumProtectedImages::protectReplies($thread);
        }
    }

    private static function applyReadExp(ForumProfile $profile, ForumThread $thread, ?int $readExp): void
    {
        if ($readExp === null || $readExp === (int) $thread->read_exp) {
            return;
        }
        if ($readExp < 0) {
            ForumAccess::fail('forum_content.error_read_exp', ['n' => (int) $profile->exp]);
        }
        if ($readExp > 0) {
            if (! ForumSettings::bool('read_exp_enabled')) {
                ForumAccess::fail('forum_content.error_read_exp_disabled');
            }
            if ($readExp > (int) $profile->exp) {
                ForumAccess::fail('forum_content.error_read_exp', ['n' => (int) $profile->exp]);
            }
            if ($readExp > (int) $thread->read_exp && ForumThreadPurchase::query()->where('thread_id', $thread->id)->whereNull('revoked_at')->exists()) {
                ForumAccess::deny('has_buyers');
            }
        }
        $thread->read_exp = $readExp;
    }

    private static function cleanPreview(ForumThread $thread): void
    {
        if (! ForumHiddenContent::has($thread->preview)) {
            return;
        }
        $preview = trim(ForumHiddenContent::strip($thread->preview));
        if ($preview === '') {
            ForumAccess::fail('forum_content.error_preview_hidden');
        }
        $thread->preview = $preview;
    }

    private static function ensureProtected(ForumProfile $profile, ForumPost $post): void
    {
        $body = (string) $post->body;
        if (array_filter(ForumContent::images($body), ForumContent::isPublicImage(...)) === []) {
            return;
        }
        $post->forceFill(['body' => ForumProtectedImages::protect($profile, $body, true)])->save();
        ForumImages::syncPost($post);
    }
}
