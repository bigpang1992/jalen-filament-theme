@php
    use App\Support\Feedback\FrontFeedbackPage;
    use App\Support\Forum\ForumLayout;
    use App\Support\FrontLocale;
    use App\Support\FrontNav;
    use App\Support\FrontSkin;
    use App\Support\Mobile\FrontView;
    use App\Support\Mobile\MobileAssets;
    use App\Support\Mobile\MobileNav;

    $locale = FrontLocale::normalize(app()->getLocale());
    $mobilePage = FrontView::currentPage();
    $skin = MobileAssets::skin();
    $forumUi = FrontSkin::usesForumUi();
    $mallUi = FrontSkin::usesMallUi();
    $forumMall = $forumUi && ForumLayout::isMallPage();
    $cartCount = (int) ($cartCount ?? 0);
    $navItems = FrontNav::items();
    $moreLinks = MobileNav::moreLinks($navItems);
    $tabs = MobileNav::tabs($cartCount);
    $searchUrl = MobileNav::searchUrl();
    $isRoot = $mobileRoot ?? MobileNav::isRoot();
    $backUrl = $mobileBack ?? ($forumMall && ! request()->routeIs('front.forum.shop', 'front.forum.my.*') ? route('front.forum.shop') : FrontLocale::homeUrl());
    $actions = trim($__env->yieldContent('mobile_actions'));
    $focus = ($mobileChrome ?? 'default') === 'focus' || $actions !== '';
    $content = $__env->yieldContent('content');
    if ($actions !== '') {
        $content .= '<div class="jf-m-actionbar">'.$actions.'</div>';
    }
    $pageContent = FrontFeedbackPage::render($content);
@endphp
<!DOCTYPE html>
<html lang="{{ FrontLocale::htmlLang($locale) }}" dir="{{ FrontLocale::isRtl($locale) ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @include('front.layouts.partials.seo')
    <x-favicons />
    <link rel="preload" href="{{ asset('css/front-mobile.css') }}" as="style">
    <link rel="stylesheet" href="{{ asset('css/front-mobile.css') }}">
    @foreach (MobileAssets::styles($mobilePage) as $style)
        <link rel="stylesheet" href="{{ asset($style) }}">
    @endforeach
    @include('front.partials.feedback-assets', ['part' => 'head'])
    @if (\App\Support\AiCs\AiCsGate::widgetVisible())
        <link rel="stylesheet" href="{{ asset('css/front-mobile-ai-cs.css') }}">
    @endif
    @if (\App\Support\MarketRegion::shouldShowConsentBanner(request()) || (\App\Support\Shop\SocialAuthService::isEnabled() && request()->routeIs('front.shop.login', 'front.shop.register', 'front.shop.profile')))
        <link rel="stylesheet" href="{{ asset('css/front-overseas.css') }}">
    @endif
    @stack('head')
</head>
<body class="jf-m-body jf-m-skin-{{ $skin }}{{ $focus ? ' jf-m-focus' : '' }}{{ $actions !== '' ? ' jf-m-has-actions' : '' }}" data-jf-view="mobile" data-jf-page="{{ $mobilePage }}">
<a class="jf-skip" href="#jf-main">{{ __('front.nav.skip') }}</a>
<div class="jf-m-shell">
    @include('front.mobile.layouts.partials.topbar')
    @if (filled($announcement ?? null))
        <div class="jf-m-announce" role="status">{{ $announcement }}</div>
    @endif

    <main class="jf-m-main" id="jf-main">
        @if ($forumMall)
            <div class="jf-m-mall jf-forum-mall">
                @if (request()->routeIs('front.forum.shop', 'front.cms.products', 'front.shop.brands', 'front.shop.seckills', 'front.shop.groups', 'front.shop.coupon_center', 'front.cms.news'))
                    @include('front.mobile.layouts.partials.mall-nav')
                @endif
                {!! $pageContent !!}
            </div>
        @else
            {!! $pageContent !!}
        @endif
        @if ($mallUi && ! $focus)
            @include('front.mobile.layouts.partials.mall-services')
        @endif
    </main>

    @include('front.mobile.partials.ai-cs')
    @include('front.partials.cookie-consent')
    @unless ($focus)
        @include('front.mobile.layouts.partials.footer')
    @endunless
</div>
@unless ($focus)
    @include('front.mobile.layouts.partials.tabbar')
@endunless
@include('front.mobile.layouts.partials.drawer')
@foreach (MobileAssets::scripts($mobilePage) as $script)
    <script src="{{ asset($script) }}" defer></script>
@endforeach
<script src="{{ asset('js/front-rich-video.js') }}" defer data-label-play="{{ __('front.rich_video.play') }}" data-label-close="{{ __('front.rich_video.close') }}"></script>
@include('front.partials.feedback-assets', ['part' => 'script'])
@stack('scripts')
</body>
</html>
