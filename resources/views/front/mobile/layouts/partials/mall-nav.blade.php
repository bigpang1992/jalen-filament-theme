<nav class="jf-m-chips jf-m-mallnav" aria-label="{{ __('front.forum.nav_shop') }}">
    <a class="{{ request()->routeIs('front.forum.shop') ? 'is-active' : '' }}" href="{{ route('front.forum.shop') }}">{{ __('front.forum.shop_home') }}</a>
    <a class="{{ request()->routeIs('front.cms.products') && ! request()->filled('category') && ! request()->filled('sort') ? 'is-active' : '' }}" href="{{ route('front.cms.products') }}">{{ __('front.shop.all_categories') }}</a>
    @foreach (array_slice(\App\Support\FrontNav::shopItems(), 2) as $item)
        <a class="{{ $item['active'] ? 'is-active' : '' }}" href="{{ $item['url'] }}">{{ $item['label'] }}</a>
    @endforeach
</nav>
