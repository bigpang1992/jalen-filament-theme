<?php

declare(strict_types=1);

namespace App\Support\Forum\Social;

use App\Models\Forum\ForumBlock;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Support\Forum\Content\ForumHiddenContent;
use App\Support\Forum\ForumNotifier;
use App\Support\Forum\ForumProfiles;
use App\Support\Forum\ForumSettings;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

final class ForumMentions
{
    public const MAX_LIMIT = 20;

    private const LEDGER = 'forum_mentions';

    public static function notify(ForumThread $thread, ForumPost $post): void
    {
        $limit = min(self::MAX_LIMIT, ForumSettings::int('mention_limit'));
        if ($limit <= 0 || ! $post->isPublished() || ! $thread->isPublished()) {
            return;
        }
        $body = (string) $post->body;
        $names = self::parse(self::revealed($body), $limit);
        if ($names === []) {
            return;
        }

        $authorId = (int) $post->customer_id;
        $profiles = ForumProfile::query()
            ->with('group')
            ->whereIn('username', $names)
            ->where('customer_id', '!=', $authorId)
            ->get();
        if ($profiles->isEmpty()) {
            return;
        }
        ForumPost::query()->whereKey($post->id)->lockForUpdate()->value('id');
        $profiles = self::pending($profiles, $post, $authorId);
        $readers = ForumReaderBatch::readers($thread, $profiles, self::hiddenOnly($profiles, $body, $limit));
        if ($readers === []) {
            return;
        }

        $now = now();
        DB::table(self::LEDGER)->insertOrIgnore(array_map(
            fn (int $id): array => ['post_id' => $post->id, 'customer_id' => $id, 'created_at' => $now],
            $readers,
        ));
        ForumNotifier::sendMany($readers, ForumNotifier::MENTION, $authorId, (int) $thread->id, (int) $post->id);
    }

    private static function revealed(string $body): string
    {
        $out = '';
        $cursor = 0;
        foreach (ForumHiddenContent::blocks($body) as $block) {
            $out .= substr($body, $cursor, $block['start'] - $cursor).' '.$block['inner'].' ';
            $cursor = $block['end'];
        }

        return $out.substr($body, $cursor);
    }

    /**
     * @param  Collection<int, ForumProfile>  $profiles
     * @return list<int>
     */
    private static function hiddenOnly(Collection $profiles, string $body, int $limit): array
    {
        if (! ForumHiddenContent::has($body)) {
            return [];
        }
        $visible = array_flip(array_map('mb_strtolower', self::parse(ForumHiddenContent::strip($body), $limit)));

        return $profiles
            ->reject(fn (ForumProfile $p): bool => isset($visible[mb_strtolower((string) $p->username)]))
            ->map(fn (ForumProfile $p): int => (int) $p->customer_id)
            ->values()
            ->all();
    }

    /** @return list<string> */
    public static function parse(?string $body, int $limit): array
    {
        $body = (string) $body;
        if ($limit <= 0 || ! str_contains($body, '@')) {
            return [];
        }

        $body = preg_replace('/```.*?```|`[^`\n]*`|https?:\/\/\S+/su', ' ', $body) ?? $body;
        $pattern = ForumProfiles::USERNAME_PATTERN;
        $inner = substr($pattern, 2, (int) strrpos($pattern, '$/') - 2);
        preg_match_all('/(?<![A-Za-z0-9_.@\/-])@('.$inner.')(?![\p{L}\p{N}_-])/u', $body, $matches);

        $names = [];
        foreach ($matches[1] as $name) {
            if (preg_match($pattern, $name) !== 1) {
                continue;
            }
            $names[mb_strtolower($name)] ??= $name;
            if (count($names) >= $limit) {
                break;
            }
        }

        return array_values($names);
    }

    /**
     * @param  Collection<int, ForumProfile>  $profiles
     * @return Collection<int, ForumProfile>
     */
    private static function pending(Collection $profiles, ForumPost $post, int $authorId): Collection
    {
        if ($profiles->isEmpty()) {
            return $profiles;
        }
        $ids = $profiles->map(fn (ForumProfile $p): int => (int) $p->customer_id)->all();
        $done = DB::table(self::LEDGER)->where('post_id', $post->id)->whereIn('customer_id', $ids)->lockForUpdate()->pluck('customer_id')->all();
        $blocked = ForumBlock::query()->where('customer_id', $authorId)->whereIn('blocked_id', $ids)->pluck('blocked_id')->all();
        $skip = array_flip(array_map('intval', [...$done, ...$blocked]));

        return $profiles->reject(fn (ForumProfile $p): bool => isset($skip[(int) $p->customer_id]))->values();
    }
}
