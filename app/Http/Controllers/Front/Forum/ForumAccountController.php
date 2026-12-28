<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front\Forum;

use App\Enums\ProductKind;
use App\Models\Forum\ForumCreditLog;
use App\Models\Forum\ForumFavorite;
use App\Models\Forum\ForumMembershipPlan;
use App\Models\Forum\ForumNotification;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumThread;
use App\Models\Shop\Customer;
use App\Models\Shop\ShopDigitalDelivery;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumFeed;
use App\Support\Forum\ForumMemberships;
use App\Support\Forum\ForumNotifier;
use App\Support\Forum\ForumProfiles;
use App\Support\Forum\ForumSettings;
use App\Support\Forum\Play\ForumPlayHooks;
use App\Support\Forum\Social\ForumSocialHooks;
use App\Support\Mobile\FrontView;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ForumAccountController extends ForumController
{
    public function user(string $locale, int $id): View
    {
        $customer = Customer::query()->find($id);
        abort_unless($customer && $customer->isMember(), 404);
        $user = ForumProfiles::for($customer);
        $viewer = ForumProfiles::current();
        abort_if($user->isBanned(), 404);
        abort_if(! $viewer && ! ForumSettings::bool('guest_can_view'), 403, __('front.forum.error_no_permission'));
        $threads = ForumFeed::sort(ForumFeed::visible($viewer)->where('customer_id', $customer->id), ForumFeed::SORT_NEW)->paginate(15);

        return FrontView::page('front.forum.user', [
            'user' => $user,
            'group' => ForumProfiles::effectiveGroup($user),
            'plan' => ForumMemberships::activePlan((int) $customer->id),
            'joinedAt' => $customer->created_at,
            'threads' => $threads,
            'viewer' => $viewer,
            'social' => ForumSocialHooks::userData($user, $viewer),
            'play' => ForumPlayHooks::userData($user, $viewer),
        ]);
    }

    public function posts(Request $request): View
    {
        $profile = $this->profile();
        $tab = $request->query('tab') === 'replies' ? 'replies' : 'threads';
        $items = $tab === 'replies'
            ? ForumPost::query()
                ->where('customer_id', $profile->customer_id)
                ->where('is_first', false)
                ->where('status', '!=', ForumThread::DELETED)
                ->whereHas('thread', fn ($query) => $query->where('status', '!=', ForumThread::DELETED)->whereIn('board_id', ForumAccess::visibleBoardIds($profile)))
                ->with('thread:id,title,board_id,status')
                ->latest()
                ->paginate(20)
            : ForumFeed::sort(
                ForumFeed::listing()->where('customer_id', $profile->customer_id)->where('status', '!=', ForumThread::DELETED),
                ForumFeed::SORT_NEW,
            )->paginate(20);

        return FrontView::page('front.forum.my.posts', ['tab' => $tab, 'items' => $items->withQueryString()]);
    }

    public function favorites(): View
    {
        $profile = $this->profile();
        $ids = ForumFavorite::query()->where('customer_id', $profile->customer_id)->select('thread_id');

        return FrontView::page('front.forum.my.favorites', [
            'threads' => ForumFeed::sort(ForumFeed::visible($profile)->whereIn('id', $ids), ForumFeed::SORT_LATEST)->paginate(20),
        ]);
    }

    public function notifications(): View
    {
        $profile = $this->profile();
        $notifications = ForumNotification::query()
            ->where('customer_id', $profile->customer_id)
            ->with(['thread:id,title,status,board_id,customer_id', 'actor.forumProfile'])
            ->latest()
            ->orderByDesc('id')
            ->paginate(20);
        foreach ($notifications as $note) {
            $thread = $note->thread;
            if ($thread && ! $thread->isOwnedBy((int) $profile->customer_id) && ! ForumAccess::canOpenThread($profile, $thread)) {
                $note->setRelation('thread', null);
            }
        }

        return FrontView::page('front.forum.my.notifications', [
            'notifications' => $notifications,
            'unread' => ForumNotifier::unreadCount((int) $profile->customer_id),
        ]);
    }

    public function readNotifications(): RedirectResponse
    {
        ForumNotifier::markAllRead((int) $this->profile()->customer_id);

        return back()->with('forum_ok', __('front.forum.saved'));
    }

    public function purchases(): View
    {
        return FrontView::page('front.forum.my.purchases', [
            'deliveries' => ShopDigitalDelivery::query()
                ->where('customer_id', $this->profile()->customer_id)
                ->whereNull('revoked_at')
                ->with('order:id,number')
                ->latest()
                ->orderByDesc('id')
                ->paginate(15),
        ]);
    }

    public function credits(): View
    {
        $profile = $this->profile();

        return FrontView::page('front.forum.my.credits', [
            'profile' => $profile,
            'logs' => ForumCreditLog::query()->where('customer_id', $profile->customer_id)->latest()->orderByDesc('id')->paginate(20),
        ]);
    }

    public function membership(): View
    {
        $profile = ForumProfiles::current();
        $customerId = $profile ? (int) $profile->customer_id : 0;

        return FrontView::page('front.forum.membership', [
            'profile' => $profile,
            'active' => $profile ? ForumMemberships::activePlan($customerId) : null,
            'expiresAt' => $profile ? ForumMemberships::expiresAt($customerId) : null,
            'plans' => ForumMembershipPlan::query()
                ->where('is_active', true)
                ->with([
                    'forumGroup',
                    'products' => fn ($query) => $query->where('is_visible', true)->where('product_kind', ProductKind::Membership->value)->orderBy('price'),
                ])
                ->orderBy('sort')
                ->orderBy('id')
                ->get(),
        ]);
    }
}
