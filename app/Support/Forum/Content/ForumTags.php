<?php

declare(strict_types=1);

namespace App\Support\Forum\Content;

use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumTag;
use App\Models\Forum\ForumThread;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumCounters;
use App\Support\Forum\ForumFeed;
use App\Support\Forum\ForumFilter;
use App\Support\Forum\ForumSettings;
use App\Support\Forum\Social\ForumRelations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

final class ForumTags
{
    private const PIVOT = 'forum_thread_tag';

    public static function limit(): int
    {
        return min(20, ForumSettings::int('tag_limit'));
    }

    /** @return list<string> */
    public static function parse(string $input): array
    {
        $out = [];
        foreach (preg_split('/[,，、;；\r\n]+/u', $input) ?: [] as $part) {
            $name = self::normalize($part);
            if ($name !== '') {
                $out[mb_strtolower($name)] ??= $name;
            }
        }

        return array_values($out);
    }

    public static function normalize(string $name): string
    {
        $name = (string) preg_replace('/[^\p{L}\p{N}\p{M} _+#.-]+/u', '', $name);
        $name = trim((string) preg_replace('/\s+/u', ' ', $name));

        return trim(ltrim($name, '#'));
    }

    /** @param  list<string>  $names */
    public static function sync(ForumThread $thread, array $names): void
    {
        $limit = self::limit();
        if ($limit <= 0) {
            return;
        }
        $names = self::validate($names, $limit);

        DB::transaction(function () use ($thread, $names): void {
            $target = self::resolve($names);
            $current = DB::table(self::PIVOT)->where('thread_id', $thread->id)->pluck('tag_id')->map(fn ($id): int => (int) $id)->all();
            $added = array_values(array_diff($target, $current));
            $removed = array_values(array_diff($current, $target));

            if ($removed !== []) {
                DB::table(self::PIVOT)->where('thread_id', $thread->id)->whereIn('tag_id', $removed)->delete();
                ForumCounters::bump(ForumTag::query()->whereKey($removed), 'thread_count', -1);
            }
            if ($added !== []) {
                DB::table(self::PIVOT)->insert(array_map(fn (int $id): array => ['thread_id' => $thread->id, 'tag_id' => $id], $added));
                ForumCounters::bump(ForumTag::query()->whereKey($added), 'thread_count', 1);
            }
        });
    }

    public static function detachThread(ForumThread $thread): void
    {
        $ids = DB::table(self::PIVOT)->where('thread_id', $thread->id)->pluck('tag_id')->all();
        if ($ids === []) {
            return;
        }
        DB::table(self::PIVOT)->where('thread_id', $thread->id)->delete();
        ForumCounters::bump(ForumTag::query()->whereKey($ids), 'thread_count', -1);
    }

    /** @return Collection<int, ForumTag> */
    public static function forThread(ForumThread $thread): Collection
    {
        return $thread->tags()->active()->orderBy('forum_tags.id')->get(['forum_tags.id', 'forum_tags.name']);
    }

    /** @return Collection<int, ForumTag> 只列出当前访客至少能看到一个主题的标签 */
    public static function popular(?ForumProfile $profile, int $limit): Collection
    {
        $boards = ForumAccess::visibleBoardIds($profile);
        if ($boards === []) {
            return new Collection;
        }

        $blocked = $profile ? ForumRelations::blockedIds((int) $profile->customer_id) : [];
        $visible = fn (Builder $query) => $query
            ->where('forum_threads.status', ForumThread::PUBLISHED)
            ->whereIn('forum_threads.board_id', $boards)
            ->when($blocked !== [], fn (Builder $inner) => $inner->whereNotIn('forum_threads.customer_id', $blocked));

        return once(function () use ($visible, $limit): Collection {
            $tags = ForumTag::query()
                ->active()
                ->where('thread_count', '>', 0)
                ->whereHas('threads', $visible)
                ->withCount(['threads as visible_count' => $visible])
                ->orderByDesc('thread_count')
                ->orderBy('id')
                ->limit($limit)
                ->get(['id', 'name', 'thread_count']);
            $tags->each(fn (ForumTag $tag) => $tag->setAttribute('thread_count', (int) $tag->getAttribute('visible_count')));

            return $tags->sortByDesc('thread_count')->values();
        });
    }

    /** @return Builder<ForumThread> */
    public static function threads(ForumTag $tag, ?ForumProfile $profile): Builder
    {
        return ForumFeed::sort(
            ForumFeed::visible($profile)->whereIn('id', DB::table(self::PIVOT)->where('tag_id', $tag->id)->select('thread_id')),
            ForumFeed::SORT_LATEST,
        );
    }

    /**
     * @param  list<string>  $names
     * @return list<string>
     */
    private static function validate(array $names, int $limit): array
    {
        $out = [];
        foreach ($names as $name) {
            $name = self::normalize($name);
            if ($name === '') {
                continue;
            }
            if (mb_strlen($name) > ForumTag::NAME_MAX) {
                ForumAccess::fail('forum_content.error_tag_length', ['n' => ForumTag::NAME_MAX]);
            }
            $filtered = ForumFilter::apply($name);
            if ($filtered['review'] || $filtered['text'] !== $name) {
                ForumAccess::deny('sensitive');
            }
            $out[mb_strtolower($name)] ??= $name;
        }
        if (count($out) > $limit) {
            ForumAccess::fail('forum_content.error_tag_limit', ['n' => $limit]);
        }

        return array_values($out);
    }

    /**
     * @param  list<string>  $names
     * @return list<int>
     */
    private static function resolve(array $names): array
    {
        if ($names === []) {
            return [];
        }
        $now = now();
        ForumTag::query()->insertOrIgnore(array_map(fn (string $name): array => [
            'name' => $name,
            'thread_count' => 0,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ], $names));

        $tags = ForumTag::query()->whereIn('name', $names)->orderBy('id')->lockForUpdate()->get(['id', 'name', 'is_active']);
        foreach ($tags as $tag) {
            if (! $tag->is_active) {
                ForumAccess::fail('forum_content.error_tag_disabled', ['name' => $tag->name]);
            }
        }

        return $tags->map(fn (ForumTag $tag): int => (int) $tag->id)->values()->all();
    }
}
