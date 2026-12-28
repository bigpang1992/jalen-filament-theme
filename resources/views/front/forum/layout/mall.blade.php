<div class="jf-forum-mall jf-skin-mall">
    <nav class="jf-mall-nav" aria-label="{{ __('front.forum.nav_shop') }}">
        <div class="jf-container jf-mall-nav__inner">
            <a class="jf-mall-nav__all {{ request()->routeIs('front.cms.products') && ! request()->filled('category') && ! request()->filled('sort') ? 'is-active' : '' }}" href="{{ route('front.cms.products') }}">{{ __('front.shop.all_categories') }}</a>
            <a class="{{ request()->routeIs('front.forum.shop') ? 'is-active' : '' }}" href="{{ route('front.forum.shop') }}">{{ __('front.forum.shop_home') }}</a>
            @foreach (array_slice(\App\Support\FrontNav::shopItems(), 2) as $item)
                <a class="{{ $item['active'] ? 'is-active' : '' }}" href="{{ $item['url'] }}">{{ $item['label'] }}</a>
            @endforeach
        </div>
    </nav>
    @unless (request()->routeIs('front.forum.shop'))
        <nav class="jf-container jf-mall-crumb" aria-label="{{ __('front.forum.nav_shop') }}">
            <a href="{{ route('front.forum.shop') }}">{{ __('front.forum.nav_shop') }}</a>
            <span aria-hidden="true">/</span>
            <span>{{ $title ?? __('front.shop.all_products') }}</span>
        </nav>
    @endunless
    {!! $mallContent !!}
</div>
