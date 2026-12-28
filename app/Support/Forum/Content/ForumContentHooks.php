<?php

declare(strict_types=1);

namespace App\Support\Forum\Content;

use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumComposeExtras;
use App\Support\Forum\ForumSettings;
use Illuminate\Http\Request;

/** 内容扩展的接入点，由发帖流程与主题页调用。 */
final class ForumContentHooks
{
    /** @return array<string, mixed> */
    public static function rules(): array
    {
        return ForumContentInput::rules();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function extras(Request $request, array $data): array
    {
        return ForumContentInput::extras($request, $data);
    }

    /** 在事务外、保存前校验并改写正文。 */
    public static function prepareBody(ForumProfile $profile, string $body, bool $protected): string
    {
        if (ForumHiddenContent::has($body) && ! ForumSettings::bool('hide_enabled')) {
            ForumAccess::fail('forum_content.error_hide_disabled');
        }

        return ForumProtectedImages::protect($profile, $body, $protected);
    }

    /** 编辑保存前记录旧版本，处于事务内。 */
    public static function beforeEdit(ForumProfile $profile, ForumThread $thread, ForumPost $post): void
    {
        if ($post->is_first) {
            ForumThreadContent::remember($thread);
        }
        ForumRevisions::record($profile, $thread, $post);
    }

    /** 帖子保存后调用，处于事务内。 */
    public static function saved(ForumProfile $profile, ForumThread $thread, ForumPost $post, ForumComposeExtras $extras, bool $created): void
    {
        ForumAttachments::sync($profile, $thread, $post, $extras);
        if ($post->is_first) {
            ForumThreadContent::save($profile, $thread, $post, $extras, $created);
        }
    }

    /** 帖子删除或恢复后刷新主题附件标记，处于事务内。 */
    public static function statusChanged(ForumThread $thread): void
    {
        ForumAttachments::syncThreadFlag($thread);
    }

    /** 彻底删除前清理附件文件与标签计数，处于事务内。 */
    public static function purging(ForumThread $thread, ForumPost $post): void
    {
        ForumAttachments::purgeFor($thread, $post);
        if ($post->is_first) {
            ForumTags::detachThread($thread);

            return;
        }
        ForumAttachments::syncThreadFlag($thread);
    }

    /**
     * @param  list<int>  $postIds
     * @return array<string, mixed>
     */
    public static function threadData(ForumThread $thread, ?ForumProfile $profile, array $postIds): array
    {
        return ForumContentView::thread($thread, $profile, $postIds);
    }

    /** @return array<string, mixed> */
    public static function composeData(Request $request, ForumProfile $profile, ?ForumThread $thread): array
    {
        return ForumContentView::compose($request, $profile, $thread);
    }

    public static function renderPost(ForumPost $post, ForumThread $thread, ?ForumProfile $profile): string
    {
        return ForumPostRenderer::render($post, $thread, $profile);
    }
}
