@php
    use App\Support\AppModules;
    use App\Support\Forum\ForumAccess;
    use App\Support\Forum\ForumNav;
    use App\Support\Forum\ForumProfiles;
    use App\Support\Forum\Social\ForumSocialHooks;
    use App\Support\FrontLocale;
    use App\Support\FrontNav;
    use App\Support\ShopMember;
    use App\Support\SiteKind;

    $member = AppModules::hasStorefront() ? ShopMember::user() : null;
    $drawerMe = $forumUi ? ForumProfiles::current() : null;
    $forumAccount = $drawerMe ? ForumNav::account() : [];
@endphp
<div class="jf-m-drawer" id="jf-m-drawer" data-jf-m-panel role="dialog" aria-modal="true" aria-label="{{ __('front_mobile.menu') }}">
    <a class="jf-m-drawer__mask" href="#jf-main" data-jf-m-close tabindex="-1" aria-hidden="true"></a>
    <div class="jf-m-drawer__panel">
        <div class="jf-m-drawer__head">
            <a class="jf-m-brand" href="{{ FrontLocale::homeUrl() }}">
                <img src="{{ $siteLogo }}" alt="" width="32" height="32">
                <span>{{ $siteName }}</span>
            </a>
            <a class="jf-m-iconbtn" href="#jf-main" data-jf-m-close aria-label="{{ __('front_mobile.close') }}"><x-m::icon name="close" /></a>
        </div>

        @if ($searchUrl)
            <form class="jf-m-searchbar jf-m-searchbar--drawer" method="get" action="{{ $searchUrl }}" role="search">
                @if ($forumUi)
                    <select name="type" aria-label="{{ __('front.forum.search_scope') }}">
                        <option value="threads" @selected(! $forumMall || request()->routeIs('front.forum.my.*'))>{{ __('front.forum.search_threads') }}</option>
                        <option value="products" @selected($forumMall && ! request()->routeIs('front.forum.my.*'))>{{ __('front.forum.search_products') }}</option>
                    </select>
                @endif
                <input type="search" name="q" value="{{ is_string(request('q')) ? request('q') : '' }}" maxlength="{{ $forumUi ? 60 : 80 }}" enterkeyhint="search"
                    placeholder="{{ $forumUi ? __('front.forum.search_placeholder') : ($mallUi ? __('front.shop.search_placeholder') : __('front.cms.search_placeholder')) }}"
                    aria-label="{{ __('front.cms.search') }}">
                <button type="submit" aria-label="{{ __('front.cms.search_submit') }}"><x-m::icon name="search" /></button>
            </form>
        @endif

        @if (AppModules::hasStorefront())
            <div class="jf-m-drawer__account">
                @if ($member)
                    <a class="jf-m-drawer__user" href="{{ route('front.shop.account') }}">
                        <span class="jf-m-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr((string) ($drawerMe?->username ?? $member->name), 0, 1)) }}</span>
                        <span>
                            <strong>{{ $drawerMe?->username ?? $member->name }}</strong>
                            <small>{{ $drawerMe ? __('front.forum.credits').' · '.$drawerMe->credit : __('front.shop.account') }}</small>
                        </span>
                    </a>
                    @if ($drawerMe)
                        <nav class="jf-m-drawer__grid" aria-label="{{ __('front.shop.account') }}">
                            <a href="{{ route('front.forum.user', ['id' => $drawerMe->customer_id]) }}">{{ __('front.forum.my_home') }}</a>
                            <a href="{{ route('front.forum.my.posts') }}">{{ __('front.forum.my_posts') }}</a>
                            <a href="{{ route('front.forum.my.credits') }}">{{ __('front.forum.credits') }}</a>
                            @if (isset($forumAccount['front.forum.my.messages']))
                                @php $unreadMessages = ForumSocialHooks::unreadMessages((int) $drawerMe->customer_id); @endphp
                                <a href="{{ route('front.forum.my.messages') }}">{{ __('front.forum.nav_messages') }}@if ($unreadMessages > 0) <b class="jf-m-count">{{ $unreadMessages > 99 ? '99+' : $unreadMessages }}</b>@endif</a>
                            @endif
                            @foreach (['front.forum.my.props', 'front.forum.my.drafts', 'front.forum.my.settings'] as $menuRoute)
                                @if (isset($forumAccount[$menuRoute]))
                                    <a href="{{ route($menuRoute) }}">{{ $forumAccount[$menuRoute] }}</a>
                                @endif
                            @endforeach
                            @if (ForumAccess::managedBoardIds($drawerMe) !== [])
                                <a href="{{ route('front.forum.moderate') }}">{{ __('front.forum.moderate') }}</a>
                            @endif
                        </nav>
                    @endif
                @else
                    <div class="jf-m-row">
                        <a class="jf-m-btn jf-m-btn--primary" href="{{ route('front.shop.login') }}">{{ __('front.shop.login') }}</a>
                        <a class="jf-m-btn" href="{{ route('front.shop.register') }}">{{ __('front.shop.register') }}</a>
                    </div>
                @endif
            </div>
        @endif

        <nav class="jf-m-drawer__nav" aria-label="{{ __('front.nav.main') }}">
            @if ($mallUi)
                <a href="{{ route('front.cms.products') }}">{{ __('front.shop.all_categories') }}<x-m::icon name="next" /></a>
            @endif
            @foreach ($navItems as $item)
                @continue($mallUi && $item['url'] === route('front.cms.products'))
                <a class="{{ ! empty($item['active']) ? 'is-active' : '' }}" href="{{ $item['url'] }}" @if (! empty($item['active'])) aria-current="page" @endif>{{ $item['label'] }}<x-m::icon name="next" /></a>
            @endforeach
        </nav>

        @if ($forumUi)
            <p class="jf-m-drawer__label">{{ __('front.forum.nav_shop') }}</p>
            <nav class="jf-m-drawer__grid" aria-label="{{ __('front.forum.nav_shop') }}">
                @foreach (array_slice(FrontNav::shopItems(), 2) as $item)
                    <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                @endforeach
            </nav>
        @endif

        @if ($moreLinks !== [])
            <p class="jf-m-drawer__label">{{ __('front_mobile.more') }}</p>
            <nav class="jf-m-drawer__grid" aria-label="{{ __('front_mobile.more') }}">
                @foreach ($moreLinks as $item)
                    <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                @endforeach
            </nav>
        @endif

        @if (FrontLocale::showSwitcher())
            <p class="jf-m-drawer__label">{{ __('front.nav.locale') }}</p>
            <nav class="jf-m-locales" aria-label="{{ __('front.nav.locale') }}">
                @foreach (FrontLocale::switcherOptions() as $code => $label)
                    <a class="{{ $code === $locale ? 'is-active' : '' }}" href="{{ FrontLocale::switchUrl($code) }}" hreflang="{{ FrontLocale::htmlLang($code) }}" lang="{{ FrontLocale::htmlLang($code) }}" @if ($code === $locale) aria-current="true" @endif>{{ $label }}</a>
                @endforeach
            </nav>
        @endif

        <div class="jf-m-drawer__foot">
            @include('front.layouts.partials.view-mode', ['mode' => 'desktop'])
            @if (! SiteKind::isDeliverable())
                <a href="{{ url('/'.$adminPath) }}">{{ __('front.nav.admin') }}</a>
            @endif
            @if ($member)
                <form method="post" action="{{ route('front.shop.logout') }}">
                    @csrf
                    <button type="submit">{{ __('front.shop.logout') }}</button>
                </form>
            @endif
        </div>
    </div>
</div>
