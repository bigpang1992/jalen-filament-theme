<?php

declare(strict_types=1);

namespace App\Support\Forum;

use App\Models\Forum\ForumBoard;
use App\Models\Forum\ForumPollOption;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Models\Forum\ForumThreadPurchase;
use App\Models\Forum\ForumThreadType;
use App\Models\Shop\Product;
use App\Support\Forum\Content\ForumContentHooks;
use App\Support\Forum\Play\ForumPlayHooks;
use App\Support\Forum\Social\ForumRelations;
use App\Support\Forum\Social\ForumSocialHooks;
use App\Support\Shop\ShopDigital;
use Illuminate\Support\Facades\DB;

final class ForumPosting
{
    public const BODY_MAX_BYTES = 200000;

    private const DUPLICATE_WINDOW = 30;

    public static function createThread(ForumProfile $profile, ForumBoard $board, ForumThreadInput $input): ForumThread
    {
        ForumAccess::authorize($profile, ForumAccess::POST, $board);
        [$attributes, $body, $review] = self::prepareThread($profile, $board, $input);
        $status = self::initialStatus($profile, $board, true, $review);

        return DB::transaction(function () use ($profile, $board, $input, $attributes, $body, $status): ForumThread {
            ForumAccess::lockForPosting($profile, ForumAccess::POST);
            $duplicate = ForumThread::query()
                ->where('customer_id', $profile->customer_id)
                ->where('created_at', '>=', now()->subSeconds(self::DUPLICATE_WINDOW))
                ->where('title', $attributes['title'])
                ->where('status', '!=', ForumThread::DELETED)
                ->exists();
            if ($duplicate) {
                ForumAccess::fail('forum_common.duplicate_post');
            }
            $thread = ForumThread::query()->create([
                ...$attributes,
                'board_id' => $board->id,
                'customer_id' => $profile->customer_id,
                'status' => $status,
                'last_floor' => 1,
                'last_posted_at' => now(),
                'last_poster_id' => $profile->customer_id,
            ]);
            $post = ForumPost::query()->create([
                'thread_id' => $thread->id,
                'customer_id' => $profile->customer_id,
                'floor' => 1,
                'is_first' => true,
                'body' => $body,
                'status' => $status,
            ]);
            ForumImages::syncPost($post);
            ForumImages::syncPreview($thread);
            self::storePoll($thread, $input->pollOptions);
            ForumPaidThreads::syncProduct($thread);
            self::saved($profile, $thread, $post, $input->extras, true);

            if ($status === ForumThread::PUBLISHED) {
                self::publishThreadEffects($thread);
            }

            return $thread->refresh();
        });
    }

    public static function authorizeReply(ForumProfile $profile, ForumThread $thread): ForumBoard
    {
        $board = ForumBoards::find((int) $thread->board_id) ?? ForumAccess::deny('not_found');
        ForumAccess::authorize($profile, ForumAccess::REPLY, $board);
        if (! $thread->isPublished()) {
            ForumAccess::deny('not_found');
        }
        if ($thread->is_closed && ! ForumAccess::isModerator($profile, $board)) {
            ForumAccess::deny('closed');
        }
        if (! ForumAccess::canReadBody($profile, $thread)) {
            ForumAccess::deny('locked');
        }
        if (ForumRelations::isBlockedEitherWay((int) $profile->customer_id, (int) $thread->customer_id) && ! ForumAccess::isModerator($profile, $board)) {
            ForumAccess::deny('blocked');
        }

        return $board;
    }

    public static function reply(ForumProfile $profile, ForumThread $thread, string $body, ?int $quoteId = null, ?ForumComposeExtras $extras = null): ForumPost
    {
        $board = self::authorizeReply($profile, $thread);
        $quoted = $quoteId ? ForumPost::query()->published()->where('thread_id', $thread->id)->find($quoteId) : null;
        if ($quoted && ForumRelations::isBlockedEitherWay((int) $profile->customer_id, (int) $quoted->customer_id)) {
            $quoted = null;
        }
        $filtered = ForumFilter::apply($body);
        $filtered['text'] = self::prepareBody($profile, $filtered['text'], self::isProtected($thread->isPaid(), (int) $thread->read_exp));
        $status = self::initialStatus($profile, $board, false, $filtered['review']);

        return DB::transaction(function () use ($profile, $thread, $board, $filtered, $status, $quoted, $extras): ForumPost {
            $locked = ForumThread::query()->lockForUpdate()->findOrFail($thread->id);
            ForumAccess::lockForPosting($profile, ForumAccess::REPLY);
            if (! $locked->isPublished() || ($locked->is_closed && ! ForumAccess::isModerator($profile, $board))) {
                ForumAccess::deny('closed');
            }
            if (self::isProtected($locked->isPaid(), (int) $locked->read_exp) && ! self::isProtected($thread->isPaid(), (int) $thread->read_exp)) {
                ForumAccess::deny('locked');
            }
            $duplicate = ForumPost::query()
                ->where('customer_id', $profile->customer_id)
                ->where('is_first', false)
                ->where('created_at', '>=', now()->subSeconds(self::DUPLICATE_WINDOW))
                ->where('thread_id', $locked->id)
                ->where('body', $filtered['text'])
                ->where('status', '!=', ForumThread::DELETED)
                ->exists();
            if ($duplicate) {
                ForumAccess::fail('forum_common.duplicate_post');
            }
            $floor = (int) $locked->last_floor + 1;
            $locked->forceFill(['last_floor' => $floor])->save();

            $post = ForumPost::query()->create([
                'thread_id' => $locked->id,
                'customer_id' => $profile->customer_id,
                'floor' => $floor,
                'is_first' => false,
                'body' => $filtered['text'],
                'quote_post_id' => $quoted?->id,
                'status' => $status,
            ]);
            ForumImages::syncPost($post);
            self::saved($profile, $locked, $post, $extras, true);

            if ($status === ForumThread::PUBLISHED) {
                self::publishReplyEffects($locked, $post);
            }

            return $post;
        });
    }

    public static function editThread(ForumProfile $profile, ForumThread $thread, ForumThreadInput $input): ForumThread
    {
        $board = self::assertEditable($profile, $thread, (int) $thread->customer_id);
        [$attributes, $body, $review] = self::prepareThread($profile, $board, $input, $thread);

        return DB::transaction(function () use ($profile, $thread, $attributes, $body, $review, $input): ForumThread {
            $locked = ForumThread::query()->lockForUpdate()->findOrFail($thread->id);
            $board = self::assertEditable($profile, $locked, (int) $locked->customer_id);
            ForumPaidThreads::assertEditablePrice($profile, $locked, (float) $attributes['price']);
            $post = ForumPost::query()->where('thread_id', $locked->id)->where('is_first', true)->lockForUpdate()->firstOrFail();
            ForumContentHooks::beforeEdit($profile, $locked, $post);
            $locked->fill($attributes)->save();
            $post->forceFill(['body' => $body, 'edited_at' => now()])->save();
            ForumImages::syncPost($post);
            ForumImages::syncPreview($locked);
            ForumPaidThreads::syncProduct($locked);
            self::saved($profile, $locked, $post, $input->extras, false);

            if ($review || self::needsReview($profile, $board, true)) {
                ForumModeration::requeue($locked, $post);
            } elseif ($post->isPublished()) {
                ForumSocialHooks::edited($locked, $post);
            }

            return $locked->refresh();
        });
    }

    public static function editReply(ForumProfile $profile, ForumPost $post, string $body, ?ForumComposeExtras $extras = null): ForumPost
    {
        $thread = $post->thread;
        self::assertEditable($profile, $thread, (int) $post->customer_id, true);
        $filtered = ForumFilter::apply($body);
        $protected = self::isProtected($thread->isPaid(), (int) $thread->read_exp);
        $filtered['text'] = self::prepareBody($profile, $filtered['text'], $protected);

        return DB::transaction(function () use ($profile, $thread, $post, $filtered, $extras, $protected): ForumPost {
            $thread = ForumThread::query()->lockForUpdate()->findOrFail($thread->id);
            $post = ForumPost::query()->lockForUpdate()->findOrFail($post->id);
            if ($post->status === ForumThread::DELETED) {
                ForumAccess::deny('no_permission');
            }
            $board = self::assertEditable($profile, $thread, (int) $post->customer_id, true);
            if (! $protected && self::isProtected($thread->isPaid(), (int) $thread->read_exp)) {
                ForumAccess::deny('locked');
            }
            ForumContentHooks::beforeEdit($profile, $thread, $post);
            $post->forceFill(['body' => $filtered['text'], 'edited_at' => now()])->save();
            ForumImages::syncPost($post);
            self::saved($profile, $thread, $post, $extras, false);
            if ($filtered['review'] || self::needsReview($profile, $board, false)) {
                ForumModeration::requeue($thread, $post);
            } elseif ($post->isPublished()) {
                ForumSocialHooks::edited($thread, $post);
            }

            return $post->refresh();
        });
    }

    public static function deleteOwn(ForumProfile $profile, ForumPost $post): void
    {
        if (! $post->isOwnedBy((int) $profile->customer_id)) {
            ForumAccess::deny('no_permission');
        }
        if ($profile->isBanned()) {
            ForumAccess::deny('banned');
        }
        DB::transaction(function () use ($post): void {
            ForumThread::query()->lockForUpdate()->findOrFail($post->thread_id);
            if ($post->is_first && ForumThreadPurchase::query()->where('thread_id', $post->thread_id)->whereNull('revoked_at')->exists()) {
                ForumAccess::deny('has_buyers');
            }
            ForumModeration::delete($post);
        });
    }

    public static function publishThreadEffects(ForumThread $thread): void
    {
        ForumCounters::addThread($thread, 1);
        ForumRewards::award((int) $thread->customer_id, ForumRewards::THREAD, (string) $thread->id);
        $first = ForumPost::query()->where('thread_id', $thread->id)->where('is_first', true)->first();
        if ($first) {
            ForumSocialHooks::published($thread, $first);
        }
    }

    public static function isProtected(bool $paid, int $readExp): bool
    {
        return $paid || $readExp > 0;
    }

    private static function saved(ForumProfile $profile, ForumThread $thread, ForumPost $post, ?ForumComposeExtras $extras, bool $created): void
    {
        $extras ??= new ForumComposeExtras;
        ForumContentHooks::saved($profile, $thread, $post, $extras, $created);
        ForumPlayHooks::saved($profile, $thread, $post, $extras, $created);
    }

    public static function publishReplyEffects(ForumThread $thread, ForumPost $post): void
    {
        ForumCounters::addReply($thread, $post, 1);
        $actor = (int) $post->customer_id;
        ForumRewards::award($actor, ForumRewards::REPLY, (string) $post->id);

        $quoted = $post->quote_post_id ? ForumPost::query()->find($post->quote_post_id) : null;
        if ($quoted) {
            ForumNotifier::send((int) $quoted->customer_id, ForumNotifier::QUOTE, $actor, (int) $thread->id, (int) $post->id);
        }
        if (! $quoted || (int) $quoted->customer_id !== (int) $thread->customer_id) {
            ForumNotifier::send((int) $thread->customer_id, ForumNotifier::REPLY, $actor, (int) $thread->id, (int) $post->id);
        }
        ForumSocialHooks::published($thread, $post);
    }

    private static function prepareBody(ForumProfile $profile, string $body, bool $protected): string
    {
        if (strlen($body) > self::BODY_MAX_BYTES) {
            ForumAccess::fail('forum_common.body_too_long');
        }

        return ForumContentHooks::prepareBody($profile, $body, $protected);
    }

    private static function assertEditable(ForumProfile $profile, ForumThread $thread, int $ownerId, bool $isReply = false): ForumBoard
    {
        if ((int) $profile->customer_id !== $ownerId || $thread->status === ForumThread::DELETED) {
            ForumAccess::deny('no_permission');
        }
        $board = ForumBoards::find((int) $thread->board_id) ?? ForumAccess::deny('not_found');
        if ($profile->effectiveStatus() !== ForumProfile::ACTIVE) {
            ForumAccess::deny($profile->isBanned() ? 'banned' : 'muted');
        }
        if (! ForumAccess::canViewBoard($profile, $board) || ! ForumAccess::groupAllows($profile, $isReply ? ForumAccess::REPLY : ForumAccess::POST)) {
            ForumAccess::deny('no_permission');
        }
        if ($isReply && ! ForumAccess::canReadBody($profile, $thread)) {
            ForumAccess::deny('locked');
        }
        if ($thread->is_closed && ! ForumAccess::isModerator($profile, $board)) {
            ForumAccess::deny('closed');
        }

        return $board;
    }

    /** @return array{0: array<string, mixed>, 1: string, 2: bool} */
    private static function prepareThread(ForumProfile $profile, ForumBoard $board, ForumThreadInput $input, ?ForumThread $existing = null): array
    {
        $title = ForumFilter::apply($input->title);
        $body = ForumFilter::apply($input->body);
        $price = round(max(0, $input->price), 2);
        $preview = ['text' => '', 'review' => false];

        if ($price > 0) {
            if (! $existing || round((float) $existing->price, 2) !== $price) {
                ForumPaidThreads::assertCanSell($profile, $price);
            }
            $preview = ForumFilter::apply(trim((string) $input->preview));
            if ($preview['text'] === '') {
                ForumAccess::deny('preview_required');
            }
        }

        $typeId = $input->typeId
            ? ForumThreadType::query()->where('board_id', $board->id)->whereKey($input->typeId)->value('id')
            : null;
        $productId = $input->productId
            ? ShopDigital::scopeCatalog(Product::query()->where('is_visible', true))->whereKey($input->productId)->value('id')
            : null;

        $readExp = $input->extras->readExp ?? (int) ($existing->read_exp ?? 0);
        $body['text'] = self::prepareBody($profile, $body['text'], self::isProtected($price > 0, $readExp));

        $attributes = [
            'title' => mb_substr($title['text'], 0, 120),
            'type_id' => $typeId,
            'product_id' => $productId,
            'price' => $price,
            'preview' => $price > 0 ? $preview['text'] : null,
            'excerpt' => $readExp > 0 ? '' : ForumContent::plain($price > 0 ? $preview['text'] : $body['text']),
        ];

        $pollReview = ! $existing && $input->pollOptions !== [] && ForumFilter::apply(implode("\n", $input->pollOptions))['review'];

        return [$attributes, $body['text'], $title['review'] || $body['review'] || $preview['review'] || $pollReview];
    }

    private static function initialStatus(ForumProfile $profile, ForumBoard $board, bool $isThread, bool $flagged): string
    {
        return $flagged || self::needsReview($profile, $board, $isThread) ? ForumThread::PENDING : ForumThread::PUBLISHED;
    }

    private static function needsReview(ForumProfile $profile, ForumBoard $board, bool $isThread): bool
    {
        if (ForumAccess::isModerator($profile, $board)) {
            return false;
        }
        $below = ForumSettings::int('review_below_exp');
        if ($below > 0 && (int) $profile->exp < $below) {
            return true;
        }

        return match (ForumSettings::string('review_mode')) {
            ForumSettings::REVIEW_ALL => true,
            ForumSettings::REVIEW_THREADS => $isThread,
            default => false,
        };
    }

    /** @param  list<string>  $options */
    private static function storePoll(ForumThread $thread, array $options): void
    {
        if (! ForumSettings::bool('poll_enabled')) {
            return;
        }
        $labels = array_values(array_unique(array_filter(array_map(
            static fn (string $label): string => mb_substr(trim(ForumFilter::apply($label)['text']), 0, 80),
            $options,
        ))));
        if (count($labels) < 2) {
            return;
        }
        $now = now();
        ForumPollOption::query()->insert(array_map(
            static fn (string $label, int $index): array => [
                'thread_id' => $thread->id,
                'label' => $label,
                'sort' => $index,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            array_slice($labels, 0, 10),
            array_keys(array_slice($labels, 0, 10)),
        ));
    }
}
