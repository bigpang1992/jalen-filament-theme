<?php

declare(strict_types=1);

namespace App\Support\Forum\Play;

use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumRating;
use App\Models\Forum\ForumThread;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumFilter;
use App\Support\Forum\ForumNotifier;
use App\Support\Forum\ForumRewards;
use App\Support\Forum\ForumSettings;
use App\Support\Forum\Social\ForumRelations;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class ForumRatings
{
    public const PREVIEW = 5;

    public static function canRate(?ForumProfile $profile): bool
    {
        return $profile !== null
            && ForumSettings::bool('rating_enabled')
            && ForumSettings::int('rating_max') > 0
            && (int) $profile->exp >= ForumSettings::int('rating_min_exp')
            && ForumAccess::can($profile, ForumAccess::RATE);
    }

    public static function rate(ForumProfile $profile, ForumPost $post, int $score, ?string $reason = null): ForumRating
    {
        self::assertRater($profile);
        $max = ForumSettings::int('rating_max');
        if ($score < 1 || $score > $max) {
            ForumAccess::fail('forum_play.error_score', ['n' => $max]);
        }
        $raterId = (int) $profile->customer_id;
        $authorId = (int) $post->customer_id;
        if ($raterId === $authorId) {
            ForumAccess::fail('forum_play.error_rate_self');
        }
        $thread = $post->thread;
        if (! $post->isPublished() || ! $thread->isPublished() || ! ForumAccess::canOpenThread($profile, $thread)) {
            ForumAccess::deny('not_found');
        }
        if (! ForumAccess::canReadBody($profile, $thread)) {
            ForumAccess::deny('locked');
        }
        if (ForumRelations::isBlockedEitherWay($raterId, $authorId)) {
            ForumAccess::deny('blocked');
        }
        $reason = self::cleanReason($reason);

        try {
            return DB::transaction(fn (): ForumRating => self::store($raterId, $authorId, $thread, $post, $score, $reason));
        } catch (UniqueConstraintViolationException) {
            ForumAccess::fail('forum_play.error_rated');
        }
    }

    /**
     * @param  list<int>  $postIds
     * @return array<int, Collection<int, ForumRating>>
     */
    public static function forPosts(array $postIds): array
    {
        if ($postIds === []) {
            return [];
        }
        $ranked = DB::table('forum_ratings')
            ->select('forum_ratings.*')
            ->selectRaw('ROW_NUMBER() OVER (PARTITION BY post_id ORDER BY id DESC) AS rn')
            ->whereIn('post_id', $postIds);

        return ForumRating::query()
            ->fromSub($ranked, 'forum_ratings')
            ->where('rn', '<=', self::PREVIEW)
            ->orderByDesc('id')
            ->with('customer.forumProfile')
            ->get()
            ->groupBy('post_id')
            ->all();
    }

    /**
     * @param  list<int>  $postIds
     * @return list<int>
     */
    public static function ratedBy(int $customerId, array $postIds): array
    {
        if ($postIds === []) {
            return [];
        }

        return ForumRating::query()
            ->where('customer_id', $customerId)
            ->whereIn('post_id', $postIds)
            ->pluck('post_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    private static function store(int $raterId, int $authorId, ForumThread $thread, ForumPost $post, int $score, ?string $reason): ForumRating
    {
        $lockedThread = ForumThread::query()->lockForUpdate()->findOrFail($thread->id);
        $lockedPost = ForumPost::query()->lockForUpdate()->findOrFail($post->id);
        if (! $lockedThread->isPublished() || ! $lockedPost->isPublished()) {
            ForumAccess::deny('not_found');
        }

        $profiles = ForumProfile::query()
            ->with('group')
            ->whereIn('customer_id', [$raterId, $authorId])
            ->orderBy('customer_id')
            ->lockForUpdate()
            ->get()
            ->keyBy('customer_id');
        $rater = $profiles->get($raterId) ?? ForumAccess::deny('no_permission');
        self::assertRater($rater);
        self::assertLimits($raterId, (int) $lockedPost->id);

        $rating = ForumRating::query()->create([
            'post_id' => $lockedPost->id,
            'customer_id' => $raterId,
            'score' => $score,
            'reason' => $reason,
        ]);
        if (! ForumRewards::transfer($raterId, $authorId, $score, ForumRewards::RATE, 'rate:'.$lockedPost->id.':'.$raterId)) {
            ForumAccess::fail('forum_play.error_rated');
        }
        ForumPost::withoutTimestamps(fn () => ForumPost::query()->whereKey($lockedPost->id)->incrementEach([
            'rating_total' => $score,
            'rating_count' => 1,
        ]));
        ForumNotifier::send($authorId, ForumNotifier::RATED, $raterId, (int) $lockedThread->id, (int) $lockedPost->id);

        return $rating;
    }

    private static function assertRater(ForumProfile $profile): void
    {
        if (! ForumSettings::bool('rating_enabled') || ForumSettings::int('rating_max') <= 0) {
            ForumAccess::fail('forum_play.error_rating_off');
        }
        ForumAccess::authorize($profile, ForumAccess::RATE);
        $min = ForumSettings::int('rating_min_exp');
        if ((int) $profile->exp < $min) {
            ForumAccess::fail('forum_play.error_rating_exp', ['n' => $min]);
        }
    }

    private static function assertLimits(int $raterId, int $postId): void
    {
        if (ForumRating::query()->where(['post_id' => $postId, 'customer_id' => $raterId])->exists()) {
            ForumAccess::fail('forum_play.error_rated');
        }
        $limit = ForumSettings::int('rating_daily_limit');
        if ($limit <= 0) {
            return;
        }
        $today = ForumRating::query()->where('customer_id', $raterId)->where('created_at', '>=', now()->startOfDay())->count();
        if ($today >= $limit) {
            ForumAccess::fail('forum_play.error_rating_daily', ['n' => $limit]);
        }
    }

    private static function cleanReason(?string $reason): ?string
    {
        $reason = trim((string) $reason);
        if ($reason === '') {
            return null;
        }
        $filtered = ForumFilter::apply($reason);
        if ($filtered['review']) {
            ForumAccess::deny('sensitive');
        }

        return mb_substr($filtered['text'], 0, 120);
    }
}
