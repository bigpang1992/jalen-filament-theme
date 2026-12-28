@php
    $footer = \App\Support\Mobile\MobileNav::footer($siteName);
@endphp
<footer class="jf-m-footer">
    <p class="jf-m-footer__name">{{ $siteName }}</p>
    <p>{{ $footer['tag'] }}</p>
    @if ($footer['address'])<p>{{ $footer['address'] }}</p>@endif
    @if ($footer['phone'])<p><a href="tel:{{ preg_replace('/[^0-9+]/', '', $footer['phone']) }}" dir="ltr">{{ $footer['phone'] }}</a></p>@endif
    @if ($footer['email'])<p><a href="mailto:{{ $footer['email'] }}" dir="ltr">{{ $footer['email'] }}</a></p>@endif
    <nav class="jf-m-footer__links" aria-label="{{ __('front_mobile.more') }}">
        @foreach ($moreLinks as $item)
            <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
        @endforeach
    </nav>
    <div class="jf-m-footer__bottom">
        <span>&copy; {{ date('Y') }} · {{ $footer['copy'] }}</span>
        @include('front.layouts.partials.view-mode', ['mode' => 'desktop'])
    </div>
</footer>
