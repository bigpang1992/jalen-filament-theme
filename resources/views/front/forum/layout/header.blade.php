@php
    use App\Support\Forum\ForumAccess;
    use App\Support\Forum\ForumLayout;
    use App\Support\Forum\ForumNotifier;
    use App\Support\Forum\ForumProfiles;
    use App\Support\FrontLocale;

    $me = ForumProfiles::current();
    $unread = $me ? ForumNotifier::unreadCount((int) $me->customer_id) : 0;
    $searchType = $forumMall && ! request()->routeIs('front.forum.my.*') ? 'products' : 'threads';
    $query = request()->query('q');
@endphp
<div class="jf-container jf-forum-head">
    <a class="jf-forum-brand" href="{{ FrontLocale::homeUrl() }}">
        <img src="{{ $siteLogo }}" alt="" width="36" height="36">
        <span>{{ $siteName }}</span>
    </a>
    <nav class="jf-forum-nav" aria-label="{{ __('front.nav.main') }}">
        @foreach ($navItems as $item)
            <a class="{{ $item['active'] ? 'is-active' : '' }}" href="{{ $item['url'] }}">{{ $item['label'] }}</a>
        @endforeach
    </nav>
    <form class="jf-forum-search" method="get" action="{{ route('front.cms.search') }}" role="search">
        <select name="type" aria-label="{{ __('front.forum.search_scope') }}">
            <option value="threads" @selected($searchType === 'threads')>{{ __('front.forum.search_threads') }}</option>
            <option value="products" @selected($searchType === 'products')>{{ __('front.forum.search_products') }}</option>
        </select>
        <input type="search" name="q" value="{{ is_string($query) ? $query : '' }}" maxlength="60" placeholder="{{ __('front.forum.search_placeholder') }}" aria-label="{{ __('front.cms.search') }}">
        <button type="submit">{{ __('front.cms.search_submit') }}</button>
    </form>
    <div class="jf-forum-tools">
        @include('front.layouts.partials.locale')
        <a class="jf-forum-tool" href="{{ $me ? route('front.forum.my.notifications') : route('front.shop.login') }}" title="{{ __('front.forum.notifications') }}">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 9a6 6 0 1 1 12 0c0 6 2 7 2 7H4s2-1 2-7"/><path d="M10 20a2 2 0 0 0 4 0"/></svg>
            <span class="jf-forum-tool__label">{{ __('front.forum.notifications') }}</span>
            @if ($unread > 0)<b class="jf-forum-badge">{{ $unread > 99 ? '99+' : $unread }}</b>@endif
        </a>
        @php $accountLinks = $me ? \App\Support\Forum\ForumNav::account() : []; @endphp
        @if (isset($accountLinks['front.forum.my.messages']))
            @php $unreadMessages = \App\Support\Forum\Social\ForumSocialHooks::unreadMessages((int) $me->customer_id); @endphp
            <a class="jf-forum-tool" href="{{ route('front.forum.my.messages') }}" title="{{ __('front.forum.nav_messages') }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                <span class="jf-forum-tool__label">{{ __('front.forum.nav_messages') }}</span>
                @if ($unreadMessages > 0)<b class="jf-forum-badge">{{ $unreadMessages > 99 ? '99+' : $unreadMessages }}</b>@endif
            </a>
        @endif
        <a class="jf-forum-tool" href="{{ route('front.shop.cart') }}" title="{{ __('front.shop.cart') }}">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 4h2l2.4 11h10.2L20 7H6"/><circle cx="9" cy="19" r="1.3"/><circle cx="17" cy="19" r="1.3"/></svg>
            <span class="jf-forum-tool__label">{{ __('front.shop.cart') }}</span>
            @if ($cartCount > 0)<b class="jf-forum-badge">{{ $cartCount }}</b>@endif
        </a>
        @if ($me)
            <details class="jf-forum-menu">
                <summary>
                    <span class="jf-forum-avatar jf-forum-avatar--sm" aria-hidden="true">{{ ForumLayout::initial($me->username) }}</span>
                    <span class="jf-forum-menu__name">{{ $me->username }}</span>
                </summary>
                <div class="jf-forum-menu__panel">
                    <a href="{{ route('front.shop.account') }}">{{ __('front.shop.account') }}</a>
                    <a href="{{ route('front.forum.user', ['id' => $me->customer_id]) }}">{{ __('front.forum.my_home') }}</a>
                    <a href="{{ route('front.forum.my.posts') }}">{{ __('front.forum.my_posts') }}</a>
                    <a href="{{ route('front.forum.my.credits') }}">{{ __('front.forum.credits') }} · {{ $me->credit }}</a>
                    @foreach (['front.forum.my.props', 'front.forum.my.drafts', 'front.forum.my.settings'] as $menuRoute)
                        @if (isset($accountLinks[$menuRoute]))
                            <a href="{{ route($menuRoute) }}">{{ $accountLinks[$menuRoute] }}</a>
                        @endif
                    @endforeach
                    <a href="{{ route('front.shop.orders') }}">{{ __('front.shop.orders') }}</a>
                    @if (ForumAccess::managedBoardIds($me) !== [])
                        <a href="{{ route('front.forum.moderate') }}">{{ __('front.forum.moderate') }}</a>
                    @endif
                    <form method="post" action="{{ route('front.shop.logout') }}">
                        @csrf
                        <button type="submit">{{ __('front.shop.logout') }}</button>
                    </form>
                </div>
            </details>
        @else
            <a class="jf-forum-btn jf-forum-btn--sm" href="{{ route('front.shop.login') }}">{{ __('front.shop.login') }}</a>
            <a class="jf-forum-btn jf-forum-btn--sm jf-forum-btn--ghost jf-forum-hide-sm" href="{{ route('front.shop.register') }}">{{ __('front.shop.register') }}</a>
        @endif
    </div>
</div>
