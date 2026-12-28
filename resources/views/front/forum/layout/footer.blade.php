@php
    $forumSite = \Jalen\FilamentTheme\Foundation\Models\SiteSetting::current();
@endphp
<footer class="jf-forum-footer">
    <div class="jf-container jf-forum-footer__grid">
        <div>
            <p class="jf-forum-footer__name">{{ $siteName }}</p>
            <p>{{ __('front.forum.portal_lead') }}</p>
            @if (filled($forumSite->email))<p>{{ $forumSite->email }}</p>@endif
            @if (filled($forumSite->phone))<p>{{ $forumSite->phone }}</p>@endif
        </div>
        <nav aria-label="{{ __('front.forum.nav_forum') }}">
            <p class="jf-forum-footer__head">{{ __('front.forum.nav_forum') }}</p>
            <a href="{{ route('front.forum.index') }}">{{ __('front.forum.boards') }}</a>
            <a href="{{ route('front.forum.create') }}">{{ __('front.forum.new_thread') }}</a>
            <a href="{{ route('front.forum.membership') }}">{{ __('front.forum.nav_membership') }}</a>
        </nav>
        <nav aria-label="{{ __('front.forum.nav_shop') }}">
            <p class="jf-forum-footer__head">{{ __('front.forum.nav_shop') }}</p>
            <a href="{{ route('front.cms.products') }}">{{ __('front.shop.all_products') }}</a>
            <a href="{{ route('front.shop.orders') }}">{{ __('front.shop.orders') }}</a>
            <a href="{{ route('front.shop.help') }}">{{ __('front.shop.help') }}</a>
        </nav>
        <nav aria-label="{{ __('front.shop.about') }}">
            <p class="jf-forum-footer__head">{{ __('front.shop.about') }}</p>
            <a href="{{ route('front.about') }}">{{ __('front.shop.about') }}</a>
            <a href="{{ route('front.cms.page', ['slug' => 'privacy']) }}">{{ __('front.shop.privacy') }}</a>
            <a href="{{ route('front.cms.page', ['slug' => 'terms']) }}">{{ __('front.shop.terms') }}</a>
        </nav>
    </div>
    <div class="jf-container jf-forum-footer__copy">&copy; {{ date('Y') }} · {{ $siteName }} @include('front.layouts.partials.view-mode', ['mode' => 'mobile'])</div>
</footer>
