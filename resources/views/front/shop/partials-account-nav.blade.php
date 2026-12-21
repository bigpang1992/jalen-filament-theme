@php
    $accountLinks = [
        ['route' => 'front.shop.account', 'label' => __('front.shop.account'), 'match' => ['front.shop.account']],
        ['route' => 'front.shop.orders', 'label' => __('front.shop.orders'), 'match' => ['front.shop.orders', 'front.shop.order']],
        ['route' => 'front.shop.profile', 'label' => __('front.shop.profile'), 'match' => ['front.shop.profile']],
        ['route' => 'front.shop.addresses', 'label' => __('front.shop.addresses'), 'match' => ['front.shop.addresses']],
        ['route' => 'front.shop.favorites', 'label' => __('front.shop.favorites'), 'match' => ['front.shop.favorites']],
        ['route' => 'front.shop.points', 'label' => __('front.shop.points'), 'match' => ['front.shop.points']],
        ['route' => 'front.shop.wallet', 'label' => __('front.shop.wallet'), 'match' => ['front.shop.wallet']],
        ['route' => 'front.shop.coupons', 'label' => __('front.shop.coupons'), 'match' => ['front.shop.coupons']],
        ['route' => 'front.shop.after_sales', 'label' => __('front.shop.after_sale'), 'match' => ['front.shop.after_sales']],
        ['route' => 'front.shop.reviews', 'label' => __('front.shop.review'), 'match' => ['front.shop.reviews']],
        ['route' => 'front.shop.history', 'label' => __('front.shop.history'), 'match' => ['front.shop.history']],
    ];
    $currentRoute = optional(request()->route())->getName();
@endphp
<aside class="jf-mall-side" aria-label="{{ __('front.shop.account') }}">
    <h2>{{ __('front.shop.account') }}</h2>
    @foreach ($accountLinks as $item)
        <a class="{{ in_array($currentRoute, $item['match'], true) ? 'is-active' : '' }}" href="{{ route($item['route']) }}">{{ $item['label'] }}</a>
    @endforeach
</aside>
