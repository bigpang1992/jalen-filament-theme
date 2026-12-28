@php
    use App\Support\FrontPage\AccountNav;
@endphp
<aside class="jf-mall-side" aria-label="{{ __('front.shop.account') }}">
    <h2>{{ __('front.shop.account') }}</h2>
    @foreach (AccountNav::items() as $item)
        <a class="{{ AccountNav::isActive($item) ? 'is-active' : '' }}" href="{{ route($item['route']) }}">{{ $item['label'] }}</a>
    @endforeach
</aside>
