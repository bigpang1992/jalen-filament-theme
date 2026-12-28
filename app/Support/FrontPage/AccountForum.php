<?php

declare(strict_types=1);

namespace App\Support\FrontPage;

use App\Enums\Forum\ForumNoticeType;
use App\Models\Forum\ForumNotification;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Support\Forum\ForumProfiles;
use App\Support\Forum\ForumRewards;
use App\Support\Forum\ForumSettings;
use App\Support\Shop\ShopForumCheckout;
use Closure;
use Illuminate\Support\Facades\Route;

final class AccountForum
{
    private const PRIVATE_ROBOTS = 'noindex, nofollow';

    private const TITLES = [
        'my.posts' => 'front.forum.my_posts',
        'my.favorites' => 'front.forum.my_favorites',
        'my.notifications' => 'front.forum.notifications',
        'my.purchases' => 'front.forum.my_purchases',
        'commerce.earnings' => 'forum_commerce.earnings',
        'content.drafts' => 'forum_content.my_drafts',
        'play.my-props' => 'front.forum.nav_my_props',
    ];

    /** @return array<string, Closure(array<string, mixed>): array<string, mixed>> */
    public static function map(): array
    {
        $map = [];
        foreach (self::TITLES as $view => $key) {
            $map['front.forum.'.$view] = static fn (array $data): array => ['title' => __($key)];
        }

        return $map + [
            'front.forum.my.credits' => static fn (array $data): array => self::credits(),
            'front.forum.social.messages' => static fn (array $data): array => self::private('messages'),
            'front.forum.social.relations' => static fn (array $data): array => self::private('relations'),
            'front.forum.social.conversation' => static fn (array $data): array => self::conversation($data),
            'front.forum.social.settings' => static fn (array $data): array => self::settings($data),
        ];
    }

    public static function noticeText(ForumNotification $note): string
    {
        $key = ForumNoticeType::tryFrom((string) $note->type)?->labelKey() ?? 'front.forum.notice_'.$note->type;

        return (string) __($key, ['name' => $note->actor ? ForumProfiles::displayName($note->actor) : __('front.forum.admin')]);
    }

    /** @return array{label: string, url: string|null}|null */
    public static function noticeTarget(ForumNotification $note): ?array
    {
        if ($note->thread) {
            $url = $note->thread->status !== ForumThread::DELETED
                ? route('front.forum.thread', ['id' => $note->thread_id]).($note->post_id ? '#p'.$note->post_id : '')
                : null;

            return ['label' => (string) $note->thread->title, 'url' => $url];
        }

        return match (true) {
            $note->type === 'follow' && (bool) $note->actor_id => [
                'label' => ForumProfiles::displayName($note->actor),
                'url' => route('front.forum.user', ['id' => $note->actor_id]),
            ],
            $note->type === 'membership_expiring' => ['label' => (string) __('front.forum.renew'), 'url' => route('front.forum.membership')],
            $note->type === 'delivery_failed' => ['label' => (string) __('front.shop.orders'), 'url' => route('front.shop.orders')],
            $note->type === 'medal' && Route::has('front.forum.medals') => ['label' => (string) __('front.forum.nav_medals'), 'url' => route('front.forum.medals')],
            default => null,
        };
    }

    public static function creditReason(string $reason): string
    {
        return (string) ($reason === ForumRewards::RESTORE ? __('forum_common.credit_restore') : __('front.forum.credit_'.$reason));
    }

    /** @return array<string, mixed> */
    private static function credits(): array
    {
        return [
            'title' => __('front.forum.credits'),
            'creditRule' => __('front.forum.credit_rule', [
                'thread' => ForumSettings::int('credit_thread'),
                'reply' => ForumSettings::int('credit_reply'),
                'checkin' => ForumSettings::int('credit_checkin'),
                'cap' => ForumSettings::int('credit_daily_cap'),
            ]),
            'redeemRule' => ShopForumCheckout::isRedeemEnabled()
                ? __('front.forum.credit_redeem_rule', ['rate' => ForumSettings::int('credit_redeem_rate'), 'percent' => ForumSettings::int('credit_redeem_max_percent')])
                : null,
        ];
    }

    /** @return array<string, mixed> */
    private static function private(string $key): array
    {
        return ['title' => __('forum_social.'.$key), 'robots' => self::PRIVATE_ROBOTS];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function conversation(array $data): array
    {
        /** @var ForumProfile $peer */
        $peer = $data['peer'];

        return [
            'title' => __('forum_social.conversation_with', ['name' => $peer->username]),
            'robots' => self::PRIVATE_ROBOTS,
            'peerId' => $peer->customer_id,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function settings(array $data): array
    {
        return self::private('settings') + [
            'checked' => session()->hasOldInput('pm_policy') ? (array) old('muted', []) : $data['muted'],
        ];
    }
}
