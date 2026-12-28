<?php

declare(strict_types=1);

namespace App\Support\FrontPage;

use App\Models\Forum\ForumBoard;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumProp;
use App\Models\Forum\ForumThread;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumBoards;
use App\Support\Forum\ForumMemberships;
use App\Support\Forum\ForumNav;
use App\Support\Forum\ForumProfiles;
use App\Support\Forum\Play\ForumProps;
use App\Support\Forum\Play\Props\PropEffects;
use Closure;

final class ForumPages
{
    private const NOINDEX = 'noindex, nofollow';

    private const NOINDEX_FOLLOW = 'noindex, follow';

    /** @return array<string, Closure(array<string, mixed>): array<string, mixed>> */
    public static function map(): array
    {
        return [
            'front.forum.board' => static fn (array $data): array => self::board($data),
            'front.forum.thread' => static fn (array $data): array => self::thread($data),
            'front.forum.user' => static fn (array $data): array => [
                'title' => $data['user']->username,
                'robots' => self::NOINDEX_FOLLOW,
            ],
            'front.forum.compose' => static fn (array $data): array => [
                'title' => $data['thread'] ? __('front.forum.edit_thread') : __('front.forum.new_thread'),
            ],
            'front.forum.content.revisions' => static fn (array $data): array => [
                'title' => __('forum_content.revisions'),
                'robots' => self::NOINDEX,
            ],
            'front.forum.social.online' => static fn (array $data): array => [
                'title' => __('forum_social.online'),
                'robots' => self::NOINDEX_FOLLOW,
            ],
            'front.forum.social.ranking' => static fn (array $data): array => [
                'title' => __('forum_social.ranking'),
            ],
            'front.forum.play.props' => static fn (array $data): array => self::props($data),
            'front.forum.portal' => static fn (array $data): array => [
                'title' => __('front.forum.nav_portal'),
                'description' => __('front.forum.portal_lead'),
                ...self::sidebar($data),
            ],
            'front.forum.index' => static fn (array $data): array => [
                'title' => __('front.forum.nav_forum'),
                'description' => __('front.forum.portal_lead'),
                ...self::sidebar($data),
            ],
            'front.forum.partials.post' => static fn (array $data): array => self::post($data),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function board(array $data): array
    {
        /** @var ForumBoard $board */
        $board = $data['board'];
        /** @var ForumProfile|null $profile */
        $profile = $data['profile'];

        return [
            'title' => ForumBoards::label($board),
            'description' => $board->t('description', '') ?: __('front.forum.portal_lead'),
            'robots' => ForumBoards::isPubliclyListed($board) ? null : self::NOINDEX,
            'boardUrl' => static fn (array $params = []): string => route('front.forum.board', ['slug' => $board->slug, ...array_filter($params)]),
            'bulkForm' => $profile && ForumAccess::isModerator($profile, $board) ? 'jf-forum-bulk' : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function thread(array $data): array
    {
        /** @var ForumThread $thread */
        $thread = $data['thread'];
        $listed = $thread->isPublished() && $thread->read_exp === 0 && ForumBoards::isPubliclyListed($data['board']);

        return [
            'title' => $thread->title,
            'description' => ((int) $thread->read_exp <= 0 && $thread->excerpt) ?: __('front.forum.portal_lead'),
            'ogType' => 'article',
            'robots' => $listed ? null : self::NOINDEX,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function props(array $data): array
    {
        $offers = [];
        /** @var ForumProp $prop */
        foreach ($data['props'] as $prop) {
            $offers[$prop->id] = [
                'effect' => PropEffects::of($prop),
                'maxQty' => min(ForumProps::MAX_QTY, $prop->stock ?? ForumProps::MAX_QTY, $prop->daily_limit ?: ForumProps::MAX_QTY),
            ];
        }

        return [
            'title' => __('front.forum.nav_props'),
            'propOffers' => $offers,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function post(array $data): array
    {
        /** @var ForumPost $post */
        $post = $data['post'];
        /** @var ForumThread $thread */
        $thread = $data['thread'];
        /** @var ForumProfile|null $profile */
        $profile = $data['profile'];

        return [
            'postAuthor' => ForumProfiles::displayName($post->author),
            'authorProfile' => $post->author?->forumProfile,
            'mine' => $profile && $post->isOwnedBy((int) $profile->customer_id),
            'interactive' => $profile && $thread->isPublished() && $post->isPublished(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function sidebar(array $data): array
    {
        /** @var ForumProfile|null $profile */
        $profile = $data['profile'];

        return [
            'myGroup' => $profile ? ForumProfiles::effectiveGroup($profile) : null,
            'myPlan' => $profile ? ForumMemberships::activePlan((int) $profile->customer_id) : null,
            'discover' => ForumNav::discover(),
        ];
    }
}
