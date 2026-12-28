@php
    use App\Support\FrontPage\AccountNav;
    $accountItems = AccountNav::items();
@endphp
@if (request()->routeIs('front.shop.account'))
    <nav class="jf-m-accountgrid" aria-label="{{ __('front.shop.account') }}">
        @foreach ($accountItems as $item)
            @continue($item['route'] === 'front.shop.account')
            <a href="{{ route($item['route']) }}">{{ $item['label'] }}</a>
        @endforeach
    </nav>
@else
    <nav class="jf-m-chips jf-m-accountnav" aria-label="{{ __('front.shop.account') }}" data-jf-m-scroll-active>
        @foreach ($accountItems as $item)
            @php $on = AccountNav::isActive($item); @endphp
            <a class="{{ $on ? 'is-active' : '' }}" href="{{ route($item['route']) }}" @if ($on) aria-current="page" @endif>{{ $item['label'] }}</a>
        @endforeach
    </nav>
@endif
