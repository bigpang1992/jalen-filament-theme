@extends('front.layouts.app')

@php
    $title = $page?->t('seo_title') ?: ($page?->t('title') ?: __('front.home.title'));
    $description = $page?->t('seo_description') ?: ($page?->t('excerpt') ?: __('front.meta.home_description'));
    $skin = $skin ?? null;
    $stats = $profile?->statItems() ?? [];
    $corpUi = \App\Support\FrontSkin::usesCorpUi();
    $articles = $articles ?? collect();
    $newsFeature = $articles->get(0);
    $newsGold = $articles->get(1);
    $newsRest = $articles->slice(2);
@endphp

@if ($corpUi)
@push('head')
    <link rel="preload" href="{{ \App\Support\OfficialPlaceholder::hero() }}" as="image">
@endpush
@endif

@section('content')
@include('front.cms.partials-flash')

@if ($corpUi)
    <section class="jf-corp-hero" style="background-image: linear-gradient(90deg, rgba(18, 32, 40, 0.48), rgba(18, 32, 40, 0.16) 55%, transparent), url('{{ \App\Support\OfficialPlaceholder::hero() }}');">
        <div class="jf-corp-hero__copy">
            <h1{!! \App\Support\FrontVisualEdit::attrs('home.title', '首页标题') !!}>{{ $page?->t('title') ?: $siteName }}</h1>
            @if ($page?->t('excerpt') || \App\Support\FrontVisualEdit::on())
                <p{!! \App\Support\FrontVisualEdit::attrs('home.excerpt', '首页摘要') !!}>{{ $page?->t('excerpt') }}</p>
            @endif
        </div>
    </section>

    @if ($about)
        <section class="jf-corp-about">
            <div>
                <h2>{{ __('front.cms.about_block') }}</h2>
                <p class="jf-corp-kicker">{{ __('front.cms.since') }}</p>
                <img class="jf-corp-about__photo" src="{{ \App\Support\OfficialPlaceholder::about() }}" alt="" width="640" height="420" loading="lazy" decoding="async">
            </div>
            <div>
                <p class="jf-corp-claim">{{ $page?->t('title') ?: __('front.cms.about_claim') }}</p>
                <p{!! \App\Support\FrontVisualEdit::attrs('profile.about_lead', '关于导语') !!}>{{ $profile?->t('about_lead') ?: $about->t('excerpt') }}</p>
                <a class="jf-corp-btn" href="{{ route('front.about') }}">{{ __('front.cms.explore') }} <i aria-hidden="true">›</i></a>
            </div>
        </section>
    @endif

    @if ($stats !== [])
        <section class="jf-corp-stats" aria-label="{{ __('front.cms.stats') }}">
            <div class="jf-corp-stats__grid">
                @foreach ($stats as $stat)
                    <div>
                        <strong>{{ $stat['value'] }}</strong>
                        <span>{{ $stat['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @if (($categories ?? collect())->isNotEmpty())
        <section class="jf-corp-block">
            <h2>{{ __('front.cms.products') }}</h2>
            <div class="jf-corp-cats">
                @foreach ($categories as $category)
                    <a class="jf-corp-cat jf-corp-cat--{{ $loop->index % 5 }}" href="{{ route('front.cms.products', ['category' => $category->slug]) }}" style="background-image: linear-gradient(180deg, rgba(20, 28, 32, 0.18), rgba(20, 28, 32, 0.62)), url('{{ \App\Support\OfficialPlaceholder::category($category->slug) }}');">
                        <strong>{{ $category->t('title') }} ›</strong>
                        <ul>
                            @foreach ($category->products->take(4) as $product)
                                <li>{{ $product->t('title') }}</li>
                            @endforeach
                        </ul>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @if ($sustainability)
        <section class="jf-corp-sustain" style="background-image: linear-gradient(90deg, rgba(30, 55, 28, 0.35), rgba(30, 55, 28, 0.08)), url('{{ \App\Support\OfficialPlaceholder::sustain() }}');">
            <div class="jf-corp-sustain__top">
                <h2{!! \App\Support\FrontVisualEdit::attrs('sustainability.title', '可持续标题') !!}>{{ $sustainability->t('title') }}</h2>
                <a class="jf-corp-btn" href="{{ route('front.cms.page', ['slug' => 'sustainability']) }}">{{ __('front.cms.explore') }} <i aria-hidden="true">›</i></a>
            </div>
            <div class="jf-corp-sustain__copy">
                <p{!! \App\Support\FrontVisualEdit::attrs('sustainability.excerpt', '可持续摘要') !!}>{{ $sustainability->t('excerpt') }}</p>
            </div>
        </section>
    @endif

    @if ($articles->isNotEmpty())
        <section class="jf-corp-block">
            <div class="jf-corp-head">
                <h2>{{ __('front.cms.news') }}</h2>
                <a class="jf-corp-btn jf-corp-btn--line" href="{{ route('front.cms.news') }}">{{ __('front.cms.explore') }} <i aria-hidden="true">›</i></a>
            </div>
            <div class="jf-corp-news">
                @if ($newsFeature)
                    <a class="jf-corp-news__feature" href="{{ route('front.cms.news.show', ['slug' => $newsFeature->slug]) }}" style="background-image: linear-gradient(180deg, rgba(20, 28, 32, 0.1), rgba(20, 28, 32, 0.55)), url('{{ \App\Support\OfficialPlaceholder::articleCover($newsFeature->cover, $newsFeature->slug) }}');">
                        <time>{{ optional($newsFeature->published_at)->format('Y / m / d') }}</time>
                        <h3>{{ $newsFeature->t('title') }}</h3>
                    </a>
                @endif
                @if ($newsGold)
                    <a class="jf-corp-news__gold" href="{{ route('front.cms.news.show', ['slug' => $newsGold->slug]) }}">
                        <time>{{ optional($newsGold->published_at)->format('Y / m / d') }}</time>
                        <h3>{{ $newsGold->t('title') }}</h3>
                        <p>{{ $newsGold->t('excerpt') }}</p>
                        <span>{{ __('front.cms.explore') }} ›</span>
                    </a>
                @endif
            </div>
            @if ($newsRest->isNotEmpty())
                <div class="jf-corp-news__more">
                    @foreach ($newsRest as $article)
                        <a class="jf-corp-news__card" href="{{ route('front.cms.news.show', ['slug' => $article->slug]) }}">
                            <time>{{ optional($article->published_at)->format('Y / m / d') }}</time>
                            <h3>{{ $article->t('title') }}</h3>
                            <span>{{ __('front.cms.explore') }}</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    <section class="jf-corp-block jf-corp-home-contact">
        <h2>{{ __('front.cms.contact') }}</h2>
        <p class="jf-corp-claim">{{ $page?->t('title') ?: $siteName }}</p>
        @if (filled($profile?->t('address')))
            <p>{{ $profile->t('address') }}</p>
        @endif
        @if (filled($site?->email))
            <p>{{ $site->email }}</p>
        @endif
        @if (filled($site?->phone))
            <p>{{ $site->phone }}</p>
        @endif
        <a class="jf-corp-btn" href="{{ route('front.cms.contact') }}">{{ __('front.cms.explore') }} <i aria-hidden="true">›</i></a>
    </section>
@else
<section class="jf-site-hero">
    <div class="jf-container">
        <p class="jf-site-kicker">{{ $siteName }}</p>
        <h1{!! \App\Support\FrontVisualEdit::attrs('home.title', '首页标题') !!}>{{ $page?->t('title') ?: $siteName }}</h1>
        <p class="jf-site-lead"{!! \App\Support\FrontVisualEdit::attrs('home.excerpt', '首页摘要') !!}>{{ $page?->t('excerpt') ?: __('front.cms.home_lead') }}</p>
        <div class="jf-hero__actions">
            <a class="jf-btn jf-btn--primary" href="{{ route('front.cms.products') }}">{{ __('front.cms.products') }}</a>
            <a class="jf-btn jf-btn--ghost" href="{{ route('front.cms.contact') }}">{{ __('front.cms.contact') }}</a>
        </div>
    </div>
</section>

@if ($about)
    <section class="jf-container jf-site-section">
        <div class="jf-site-section__head">
            <h2>{{ __('front.cms.about_block') }}</h2>
            <a href="{{ route('front.about') }}">{{ __('front.cms.more') }}</a>
        </div>
        <p class="jf-site-lead"{!! \App\Support\FrontVisualEdit::attrs('profile.about_lead', '关于导语') !!}>{{ $profile?->t('about_lead') ?: $about->t('excerpt') }}</p>
        @if ($about->t('excerpt') && $profile?->t('about_lead'))
            <p>{{ $about->t('excerpt') }}</p>
        @endif
    </section>
@endif

@if ($stats !== [])
    <section class="jf-site-stats" aria-label="{{ __('front.cms.stats') }}">
        <div class="jf-container jf-site-stats__grid">
            @foreach ($stats as $stat)
                <div>
                    <strong>{{ $stat['value'] }}</strong>
                    <span>{{ $stat['label'] }}</span>
                </div>
            @endforeach
        </div>
    </section>
@endif

@if (($categories ?? collect())->isNotEmpty())
    <section class="jf-container jf-site-section">
        <div class="jf-site-section__head">
            <h2>{{ __('front.cms.products') }}</h2>
            <a href="{{ route('front.cms.products') }}">{{ __('front.cms.more') }}</a>
        </div>
        @foreach ($categories as $category)
            @if ($category->products->isNotEmpty())
                <div class="jf-site-catblock">
                    <h3><a href="{{ route('front.cms.products', ['category' => $category->slug]) }}">{{ $category->t('title') }}</a></h3>
                    <div class="jf-site-grid">
                        @foreach ($category->products as $product)
                            <a class="jf-site-card" href="{{ route('front.cms.products.show', ['slug' => $product->slug]) }}">
                                <img src="{{ \App\Support\OfficialPlaceholder::productCover($product->cover, $product->category?->slug, $product->slug) }}" alt="" loading="lazy" decoding="async">
                                <h3>{{ $product->t('title') }}</h3>
                                <p>{{ $product->t('excerpt') }}</p>
                                <span class="jf-site-more">{{ __('front.cms.view_detail') }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    </section>
@endif

@if ($sustainability)
    <section class="jf-container jf-site-section jf-site-sustain">
        <div class="jf-site-section__head">
            <h2{!! \App\Support\FrontVisualEdit::attrs('sustainability.title', '可持续标题') !!}>{{ $sustainability->t('title') }}</h2>
            <a href="{{ route('front.cms.page', ['slug' => 'sustainability']) }}">{{ __('front.cms.more') }}</a>
        </div>
        <p class="jf-site-lead"{!! \App\Support\FrontVisualEdit::attrs('sustainability.excerpt', '可持续摘要') !!}>{{ $sustainability->t('excerpt') }}</p>
        <div class="jf-site-body">{!! $sustainability->t('body') !!}</div>
    </section>
@endif

@if (($articles ?? collect())->isNotEmpty())
    <section class="jf-container jf-site-section">
        <div class="jf-site-section__head">
            <h2>{{ __('front.cms.news') }}</h2>
            <a href="{{ route('front.cms.news') }}">{{ __('front.cms.more') }}</a>
        </div>
        <div class="jf-site-list">
            @foreach ($articles as $article)
                <a class="jf-site-row" href="{{ route('front.cms.news.show', ['slug' => $article->slug]) }}">
                    <div>
                        @if ($article->t('category'))
                            <p class="jf-site-kicker">{{ $article->t('category') }}</p>
                        @endif
                        <h3>{{ $article->t('title') }}</h3>
                    </div>
                    <time>{{ optional($article->published_at)->format('Y-m-d') }}</time>
                </a>
            @endforeach
        </div>
    </section>
@endif

<section class="jf-container jf-site-section jf-site-home-contact">
    <div class="jf-site-section__head">
        <h2>{{ __('front.cms.contact') }}</h2>
        <a href="{{ route('front.cms.contact') }}">{{ __('front.cms.more') }}</a>
    </div>
    @if (filled($profile?->t('address')))
        <p><strong>{{ __('front.cms.address') }}</strong> {{ $profile->t('address') }}</p>
    @endif
    @if (filled($site?->email))
        <p><strong>{{ __('front.cms.email') }}</strong> {{ $site->email }}</p>
    @endif
    @if (filled($site?->phone))
        <p><strong>{{ __('front.cms.phone') }}</strong> {{ $site->phone }}</p>
    @endif
</section>
@endif
@if (\App\Support\FrontVisualEdit::on())
    @include('jalen-filament-theme::visual-edit.shell', [
        'saveUrl' => route('front.visual.official-home'),
        'title' => '官网首页文案',
    ])
@endif
@endsection
