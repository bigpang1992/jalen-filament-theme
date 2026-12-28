@php
    use App\Support\Forum\ForumNav;
    use App\Support\Forum\ForumNotifier;
    use App\Support\Forum\ForumProfiles;
    use App\Support\Forum\Social\ForumSocialHooks;
    use App\Support\FrontLocale;

    $forumMe = $forumUi ? ForumProfiles::current() : null;
    $unread = $forumMe ? ForumNotifier::unreadCount((int) $forumMe->customer_id) : 0;
    $menuUnread = $forumMe && isset(ForumNav::account()['front.forum.my.messages']) ? ForumSocialHooks::unreadMessages((int) $forumMe->customer_id) : 0;
    $showSearchBar = $searchUrl && request()->routeIs('front.home', 'front.forum.shop') && ($mallUi || $forumUi);
@endphp
<header class="jf-header jf-m-topbar">
    <div class="jf-m-topbar__row">
        @if ($isRoot)
            <a class="jf-m-brand" href="{{ FrontLocale::homeUrl() }}">
                <img src="{{ $siteLogo }}" alt="" width="32" height="32">
                <span>{{ $siteName }}</span>
            </a>
        @else
            <a class="jf-m-iconbtn" href="{{ $backUrl }}" data-jf-m-back aria-label="{{ __('front_mobile.back') }}">
                <x-m::icon name="back" />
            </a>
            <p class="jf-m-topbar__title">{{ $mobileTitle ?? ($title ?? $siteName) }}</p>
        @endif
        <div class="jf-m-topbar__tools">
            @if ($searchUrl && ! $showSearchBar && ! request()->routeIs('front.cms.search'))
                <a class="jf-m-iconbtn" href="{{ $forumMall ? route('front.cms.search', ['type' => 'products']) : $searchUrl }}" aria-label="{{ __('front.cms.search') }}">
                    <x-m::icon name="search" />
                </a>
            @endif
            @if ($forumUi)
                <a class="jf-m-iconbtn" href="{{ $forumMe ? route('front.forum.my.notifications') : route('front.shop.login') }}" aria-label="{{ __('front.forum.notifications') }}">
                    <x-m::icon name="bell" />
                    @if ($unread > 0)<b class="jf-m-dot">{{ $unread > 99 ? '99+' : $unread }}</b>@endif
                </a>
            @endif
            @if ($focus && ($mallUi || $forumUi) && ! request()->routeIs('front.shop.checkout', 'front.shop.cart'))
                <a class="jf-m-iconbtn" href="{{ route('front.shop.cart') }}" aria-label="{{ __('front.shop.cart') }}">
                    <x-m::icon name="cart" />
                    @if ($cartCount > 0)<b class="jf-m-dot">{{ $cartCount }}</b>@endif
                </a>
            @endif
            <a class="jf-m-iconbtn" href="#jf-m-drawer" data-jf-m-open="jf-m-drawer" aria-controls="jf-m-drawer" aria-expanded="false" aria-label="{{ __('front_mobile.menu') }}">
                <x-m::icon name="menu" />
                @if ($menuUnread > 0)<b class="jf-m-dot">{{ $menuUnread > 99 ? '99+' : $menuUnread }}</b>@endif
            </a>
        </div>
    </div>
    @if ($showSearchBar)
        <form class="jf-m-searchbar" method="get" action="{{ $searchUrl }}" role="search">
            @if ($forumUi)
                <select name="type" aria-label="{{ __('front.forum.search_scope') }}">
                    <option value="threads" @selected(! $forumMall)>{{ __('front.forum.search_threads') }}</option>
                    <option value="products" @selected($forumMall)>{{ __('front.forum.search_products') }}</option>
                </select>
            @endif
            <input type="search" name="q" maxlength="{{ $forumUi ? 60 : 80 }}" enterkeyhint="search"
                placeholder="{{ $forumUi ? __('front.forum.search_placeholder') : __('front.shop.search_placeholder') }}"
                aria-label="{{ __('front.cms.search') }}">
            <button type="submit" aria-label="{{ __('front.cms.search_submit') }}"><x-m::icon name="search" /></button>
        </form>
    @endif
</header>
