<?php

declare(strict_types=1);

namespace App\Support\Forum\Play;

use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Support\Forum\ForumComposeExtras;
use App\Support\Forum\ForumSettings;
use Illuminate\Http\Request;

/** 互动扩展的接入点，由发帖流程、主题页与个人主页调用。 */
final class ForumPlayHooks
{
    /** @return array<string, mixed> */
    public static function rules(): array
    {
        return ['bounty' => ['nullable', 'integer', 'min:0', 'max:'.ForumSettings::int('bounty_max')]];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function extras(Request $request, array $data): array
    {
        $bounty = $data['bounty'] ?? 0;

        return ['bounty' => is_numeric($bounty) ? (int) $bounty : 0];
    }

    /** 帖子保存后调用，处于事务内。 */
    public static function saved(ForumProfile $profile, ForumThread $thread, ForumPost $post, ForumComposeExtras $extras, bool $created): void
    {
        if ($created && $post->is_first && $extras->bounty !== 0) {
            ForumBounties::hold($profile, $thread, $extras->bounty);
        }
    }

    /** 帖子被删除或驳回后调用，处于事务内。 */
    public static function unpublished(ForumThread $thread, ForumPost $post): void
    {
        if ($post->is_first && $thread->hasOpenBounty()) {
            ForumBounties::refund($thread);
        }
    }

    /**
     * @param  list<int>  $postIds
     * @param  list<int>  $authorIds
     * @return array<string, mixed>
     */
    public static function threadData(ForumThread $thread, ?ForumProfile $profile, array $postIds, array $authorIds): array
    {
        $viewerId = $profile ? (int) $profile->customer_id : 0;
        $ratingOn = ForumSettings::bool('rating_enabled') && $postIds !== [];
        $canRate = $ratingOn && $thread->isPublished() && ForumRatings::canRate($profile);
        $props = $profile && ForumProps::isEnabled() && ForumProps::canApplyTo($profile, $thread)
            ? ForumProps::bag($viewerId, true)
            : collect();

        return [
            'medals' => $postIds === [] ? [] : ForumMedals::forUsers($authorIds),
            'ratings' => $ratingOn ? ForumRatings::forPosts($postIds) : [],
            'canRate' => $canRate,
            'rated' => $canRate ? ForumRatings::ratedBy($viewerId, $postIds) : [],
            'ratingMax' => ForumSettings::int('rating_max'),
            'props' => $props,
            'bountyAnswer' => $postIds !== [] && $thread->bounty_post_id
                ? ForumPost::query()->published()->with('author.forumProfile')->find($thread->bounty_post_id, ['id', 'customer_id', 'floor'])
                : null,
            'canSettleBounty' => $profile !== null && $thread->hasOpenBounty() && $thread->isOwnedBy($viewerId),
        ];
    }

    /** @return array<string, mixed> */
    public static function userData(ForumProfile $user, ?ForumProfile $viewer): array
    {
        $customerId = (int) $user->customer_id;

        return ['medals' => ForumMedals::forUsers([$customerId])[$customerId] ?? collect()];
    }
}
