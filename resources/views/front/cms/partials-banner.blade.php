@php
    $bannerTitle = $bannerTitle ?? '';
    $bannerCrumbs = is_array($bannerCrumbs ?? null) ? $bannerCrumbs : [];
@endphp
@if (\App\Support\FrontSkin::usesCorpUi() && $bannerTitle !== '')
<section class="jf-corp-banner" aria-label="{{ $bannerTitle }}">
    <div class="jf-corp-banner__media" style="background-image:url('{{ \App\Support\OfficialPlaceholder::banner() }}')" aria-hidden="true"></div>
    <div class="jf-container jf-corp-banner__inner">
        <h1>{{ $bannerTitle }}</h1>
        <p class="jf-corp-crumb">
            <a href="{{ \App\Support\FrontLocale::homeUrl() }}">{{ __('front.nav.home') }}</a>
            @foreach ($bannerCrumbs as $crumb)
                <span aria-hidden="true"> &gt; </span>
                @if (! empty($crumb['url']))
                    <a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>
                @else
                    <span>{{ $crumb['label'] }}</span>
                @endif
            @endforeach
        </p>
    </div>
</section>
@endif
