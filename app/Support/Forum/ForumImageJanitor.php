<?php

declare(strict_types=1);

namespace App\Support\Forum;

use App\Models\Forum\ForumDraft;
use App\Models\Forum\ForumImage;
use App\Models\Forum\ForumPostRevision;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** 清理没有被帖子、草稿或编辑记录引用的论坛图片。 */
final class ForumImageJanitor
{
    private const GRACE_HOURS = 24;

    private const CHUNK = 200;

    /**
     * 执行业务操作，失败时删除本次新上传且未被引用的图片。
     *
     * @template T
     *
     * @param  callable(): T  $operation
     * @return T
     */
    public static function guard(int $customerId, string $body, bool $uploaded, callable $operation): mixed
    {
        if (! $uploaded) {
            return $operation();
        }
        $tokens = self::tokensIn($body);
        try {
            return $operation();
        } catch (Throwable $e) {
            $fresh = ForumImage::query()
                ->where('customer_id', $customerId)
                ->whereIn('token', $tokens)
                ->where('created_at', '>=', now()->subMinutes(5))
                ->whereDoesntHave('usages')
                ->get(['id', 'customer_id', 'token', 'path']);
            self::deleteUnreferenced($fresh->all());
            throw $e;
        }
    }

    public static function prune(): int
    {
        $removed = 0;
        ForumImage::query()
            ->where('created_at', '<', now()->subHours(self::GRACE_HOURS))
            ->whereDoesntHave('usages')
            ->select(['id', 'customer_id', 'token', 'path'])
            ->chunkById(self::CHUNK, function ($images) use (&$removed): void {
                $removed += self::deleteUnreferenced($images->all());
            });

        return $removed;
    }

    /** @param  list<ForumImage>  $images */
    private static function deleteUnreferenced(array $images): int
    {
        if ($images === []) {
            return 0;
        }
        $owners = array_values(array_unique(array_map(fn (ForumImage $image): int => (int) $image->customer_id, $images)));
        $kept = [];
        $drafts = ForumDraft::query()->whereIn('customer_id', $owners)->get(['body', 'data']);
        foreach ($drafts as $draft) {
            $kept += array_flip(self::tokensIn($draft->body."\n".(string) $draft->extra('preview', '')));
        }
        $revisions = ForumPostRevision::query()
            ->whereIn('customer_id', $owners)
            ->where('body', 'like', '%'.ForumImages::URL_PREFIX.'%')
            ->select(['id', 'body']);
        foreach ($revisions->lazyById(self::CHUNK) as $revision) {
            $kept += array_flip(self::tokensIn((string) $revision->body));
        }

        $ids = [];
        $paths = [];
        foreach ($images as $image) {
            if (! isset($kept[$image->token])) {
                $ids[] = $image->id;
                $paths[] = (string) $image->path;
            }
        }
        if ($ids === []) {
            return 0;
        }
        ForumImage::query()->whereKey($ids)->whereDoesntHave('usages')->delete();
        $remaining = ForumImage::query()->whereKey($ids)->pluck('path')->all();
        Storage::disk(ForumImages::DISK)->delete(array_values(array_diff($paths, $remaining)));

        return count($ids) - count($remaining);
    }

    /** @return list<string> */
    private static function tokensIn(string $text): array
    {
        preg_match_all('#'.preg_quote(ForumImages::URL_PREFIX, '#').'([a-z0-9]{24})\.#', $text, $matches);

        return array_values(array_unique($matches[1]));
    }
}
