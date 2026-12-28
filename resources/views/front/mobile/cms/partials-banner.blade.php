@php
    $bannerTitle = $bannerTitle ?? '';
    $bannerCrumbs = is_array($bannerCrumbs ?? null) ? $bannerCrumbs : [];
    $bannerCorp = $corpUi ?? \App\Support\FrontSkin::usesCorpUi();
@endphp
@if ($bannerTitle !== '')
    <section class="jf-m-hero jf-m-cms-banner{{ $bannerCorp ? ' jf-m-cms-banner--corp' : '' }}">
        @if ($bannerCorp)
            <img class="jf-m-cms-backdrop" src="{{ \App\Support\OfficialPlaceholder::banner() }}" alt="" decoding="async">
            <nav class="jf-m-cms-crumb" aria-label="{{ __('front_mobile_content.breadcrumb') }}">
                <a href="{{ \App\Support\FrontLocale::homeUrl() }}">{{ __('front.nav.home') }}</a>
                @foreach ($bannerCrumbs as $crumb)
                    <x-m::icon name="next" size="12" />
                    @if (! empty($crumb['url']))
                        <a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>
                    @else
                        <span aria-current="page">{{ $crumb['label'] }}</span>
                    @endif
                @endforeach
            </nav>
        @endif
        @if ($bannerKicker ?? null)
            <p class="jf-m-kicker">{{ $bannerKicker }}</p>
        @endif
        @if ($bannerHeading ?? true)
            <h1>{{ $bannerTitle }}</h1>
        @else
            <p class="jf-m-cms-banner__title">{{ $bannerTitle }}</p>
        @endif
        @if ($bannerLead ?? null)
            <p class="jf-m-lead">{{ $bannerLead }}</p>
        @endif
    </section>
@endif
