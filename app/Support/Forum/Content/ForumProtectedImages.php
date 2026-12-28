<?php

declare(strict_types=1);

namespace App\Support\Forum\Content;

use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumContent;
use App\Support\Forum\ForumImages;
use App\Support\Forum\ForumPosting;
use Illuminate\Support\Facades\DB;
use Throwable;

/** 受保护正文中的公开图片一律换成私有论坛图片。 */
final class ForumProtectedImages
{
    public const MAX_IMAGES = 10;

    private const BODY_MAX_BYTES = ForumPosting::BODY_MAX_BYTES;

    private const REPLY_CHUNK = 50;

    public static function protect(ForumProfile $profile, string $body, bool $wholeBody): string
    {
        if (! str_contains($body, '![') || (! $wholeBody && ! ForumHiddenContent::has($body))) {
            return $body;
        }
        $images = self::targets($body, $wholeBody);
        $sources = self::sources($body, $images, $wholeBody);
        if ($sources === []) {
            return $body;
        }
        if (count($sources) > self::MAX_IMAGES) {
            ForumAccess::fail('forum_content.error_image_limit', ['n' => self::MAX_IMAGES]);
        }
        ForumAccess::authorize($profile, ForumAccess::UPLOAD);

        $customerId = (int) $profile->customer_id;
        ForumImages::assertQuota($customerId, count($sources));
        $copier = new ForumImageCopier;
        try {
            $map = $copier->copy([$customerId => $sources])[$customerId] ?? [];
        } catch (Throwable $e) {
            report($e);
            ForumAccess::fail('forum_content.error_image_copy', ['src' => $sources[0]]);
        }

        $missing = array_values(array_diff($sources, array_keys($map)));
        if ($missing !== []) {
            $copier->discard();
            ForumAccess::fail('forum_content.error_image_copy', ['src' => $missing[0]]);
        }

        $rewritten = self::apply($body, $images, $map, $wholeBody);
        if (self::hasResidue($rewritten, $wholeBody) || strlen($rewritten) > self::BODY_MAX_BYTES || ! self::keepsHidden($body, $rewritten, $wholeBody)) {
            $copier->discard();
            ForumAccess::fail('forum_content.error_image_rewrite');
        }

        return $rewritten;
    }

    /** 主题转为受保护后，分批处理已有回复；无法复制的图片直接移除。 */
    public static function protectReplies(ForumThread $thread): void
    {
        $copier = new ForumImageCopier;
        ForumPost::query()
            ->where('thread_id', $thread->id)
            ->where('is_first', false)
            ->where('body', 'like', '%![%')
            ->select(['id', 'thread_id', 'customer_id', 'body'])
            ->chunkById(self::REPLY_CHUNK, function ($posts) use ($copier): void {
                self::protectChunk($posts->all(), $copier);
            });
    }

    /** 回填历史上已存在的受保护主题，返回检查过的帖子数。 */
    public static function backfill(): int
    {
        $checked = 0;
        ForumPost::query()
            ->whereIn('thread_id', ForumThread::query()->select('id')->where(fn ($query) => $query->where('price', '>', 0)->orWhere('read_exp', '>', 0)))
            ->where('body', 'like', '%![%')
            ->select(['id'])
            ->chunkById(self::REPLY_CHUNK, function ($posts) use (&$checked): void {
                $checked += $posts->count();
                DB::transaction(function () use ($posts): void {
                    $locked = ForumPost::query()
                        ->whereKey($posts->modelKeys())
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get(['id', 'thread_id', 'customer_id', 'body']);
                    self::protectChunk($locked->all(), new ForumImageCopier);
                });
            });

        return $checked;
    }

    /** @param  list<ForumPost>  $posts */
    private static function protectChunk(array $posts, ForumImageCopier $copier): void
    {
        $plans = [];
        $wanted = [];
        foreach ($posts as $post) {
            $body = (string) $post->body;
            $images = self::targets($body, true);
            $sources = self::sources($body, $images, true);
            if ($sources === []) {
                continue;
            }
            $owner = (int) $post->customer_id;
            $plans[] = [$post, $images];
            $wanted[$owner] = array_values(array_unique([...($wanted[$owner] ?? []), ...array_slice($sources, 0, self::MAX_IMAGES)]));
        }
        if ($plans === []) {
            return;
        }

        try {
            $maps = $copier->copy($wanted);
        } catch (Throwable $e) {
            // 存储故障时中止整笔操作，避免把回复里的图片永久删掉。
            report($e);
            ForumAccess::fail('forum_content.error_image_rewrite');
        }

        $changed = [];
        foreach ($plans as [$post, $images]) {
            $body = self::apply((string) $post->body, $images, $maps[(int) $post->customer_id] ?? [], true);
            if (self::hasResidue($body, true) || strlen($body) > self::BODY_MAX_BYTES || ! self::keepsHidden((string) $post->body, $body, true)) {
                $body = str_replace('![', '[', (string) $post->body);
                if (strlen($body) > self::BODY_MAX_BYTES) {
                    $body = mb_strcut($body, 0, self::BODY_MAX_BYTES);
                }
            }
            $post->body = $body;
            $changed[] = $post;
        }

        self::saveBodies($changed);
        ForumImages::syncPosts($changed);
    }

    /** @param  list<ForumPost>  $posts */
    private static function saveBodies(array $posts): void
    {
        $cases = [];
        $bindings = [];
        $ids = [];
        foreach ($posts as $post) {
            $cases[] = 'WHEN ? THEN ?';
            $bindings[] = $post->id;
            $bindings[] = $post->body;
            $ids[] = $post->id;
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        DB::update(
            'UPDATE forum_posts SET body = CASE id '.implode(' ', $cases).' END WHERE id IN ('.$placeholders.')',
            [...$bindings, ...$ids],
        );
    }

    /** @return list<array{start: int, end: int, alt: string, src: string, title: string}> */
    private static function targets(string $body, bool $wholeBody): array
    {
        $rendered = array_flip(ForumContent::images($body));
        if ($rendered === []) {
            return [];
        }
        $blocks = $wholeBody ? [] : ForumHiddenContent::blocks($body);
        $out = [];
        foreach (ForumMarkdownImages::scan($body) as $image) {
            if (! isset($rendered[$image['src']]) || ! ForumContent::isPublicImage($image['src'])) {
                continue;
            }
            if ($wholeBody || ForumHiddenContent::overlaps($blocks, $image['start'], $image['end'])) {
                $out[] = $image;
            }
        }

        return $out;
    }

    /**
     * @param  list<array{start: int, end: int, alt: string, src: string, title: string}>  $images
     * @return list<string>
     */
    private static function sources(string $body, array $images, bool $wholeBody): array
    {
        return array_values(array_unique([...array_column($images, 'src'), ...self::renderedPublic($body, $wholeBody)]));
    }

    /**
     * @param  list<array{start: int, end: int, alt: string, src: string, title: string}>  $images
     * @param  array<string, string>  $map
     */
    private static function apply(string $body, array $images, array $map, bool $wholeBody): string
    {
        $rewritten = ForumMarkdownImages::rewrite($body, $images, static fn (array $image): string => isset($map[$image['src']])
            ? ForumMarkdownImages::build($image, $map[$image['src']])
            : $image['alt']);

        if (! $wholeBody) {
            return $rewritten;
        }
        foreach (self::renderedPublic($rewritten, true) as $src) {
            $pattern = '#(?:https?://[^\s/()<>"\']+)?'.preg_quote($src, '#').'(?![A-Za-z0-9_./-])#i';
            $rewritten = (string) preg_replace($pattern, $map[$src] ?? '/removed', $rewritten);
        }

        return $rewritten;
    }

    private static function keepsHidden(string $before, string $after, bool $wholeBody): bool
    {
        if (count(ForumHiddenContent::blocks($before)) !== count(ForumHiddenContent::blocks($after))) {
            return false;
        }

        return $wholeBody || ForumHiddenContent::strip($before) === ForumHiddenContent::strip($after);
    }

    private static function hasResidue(string $body, bool $wholeBody): bool
    {
        if (self::renderedPublic($body, $wholeBody) !== []) {
            return true;
        }

        return ! $wholeBody && self::targets($body, false) !== [];
    }

    /** @return list<string> */
    private static function renderedPublic(string $body, bool $wholeBody): array
    {
        if ($wholeBody) {
            return array_values(array_filter(ForumContent::images($body), ForumContent::isPublicImage(...)));
        }

        $blocks = ForumHiddenContent::blocks($body);
        if ($blocks === []) {
            return [];
        }
        $definitions = ForumMarkdownImages::definitions($body);
        $found = ForumContent::hiddenImages($body);
        foreach ($blocks as $block) {
            if (str_contains($block['inner'], '![')) {
                $found = [...$found, ...ForumContent::images($block['inner']."\n\n".$definitions)];
            }
        }

        return array_values(array_filter(array_unique($found), ForumContent::isPublicImage(...)));
    }
}
