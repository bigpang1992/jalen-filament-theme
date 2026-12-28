@extends('front.mobile.layouts.app')

@php
    $veOn = \App\Support\FrontVisualEdit::on();
    $moreLabel = $corpUi ? __('front.cms.explore') : __('front.cms.more');
    $categories = $categories ?? collect();
@endphp

@if ($corpUi)
@push('head')
    <link rel="preload" href="{{ \App\Support\OfficialPlaceholder::hero() }}" as="image">
@endpush
@endif

@section('content')
<section class="jf-m-hero jf-m-cms-hero{{ $corpUi ? ' jf-m-cms-hero--photo' : '' }}">
    @if ($corpUi)
        <img class="jf-m-cms-backdrop" src="{{ \App\Support\OfficialPlaceholder::hero() }}" alt="" fetchpriority="high" decoding="async">
    @else
        <p class="jf-m-kicker">{{ $siteName }}</p>
    @endif
    <h1{!! \App\Support\FrontVisualEdit::attrs('home.title', '首页标题') !!}>{{ $page?->t('title') ?: $siteName }}</h1>
    @if ($corpUi)
        @if ($page?->t('excerpt') || $veOn)
            <p class="jf-m-lead"{!! \App\Support\FrontVisualEdit::attrs('home.excerpt', '首页摘要') !!}>{{ $page?->t('excerpt') }}</p>
        @endif
    @else
        <p class="jf-m-lead"{!! \App\Support\FrontVisualEdit::attrs('home.excerpt', '首页摘要') !!}>{{ $page?->t('excerpt') ?: __('front.cms.home_lead') }}</p>
        <div class="jf-m-row">
            <x-m::button variant="primary" :href="route('front.cms.products')">{{ __('front.cms.products') }}</x-m::button>
            <x-m::button :href="route('front.cms.contact')">{{ __('front.cms.contact') }}</x-m::button>
        </div>
    @endif
</section>

<x-m::page class="jf-m-cms">
    @if ($about)
        <x-m::card as="section" class="jf-m-cms-about">
            <h2>{{ __('front.cms.about_block') }}</h2>
            @if ($corpUi)
                <p class="jf-m-kicker">{{ __('front.cms.since') }}</p>
                <img class="jf-m-media" src="{{ \App\Support\OfficialPlaceholder::about() }}" alt="" width="640" height="420" loading="lazy" decoding="async">
                <p class="jf-m-cms-claim">{{ $page?->t('title') ?: __('front.cms.about_claim') }}</p>
            @endif
            <p{!! \App\Support\FrontVisualEdit::attrs('profile.about_lead', '关于导语') !!}>{{ $profile?->t('about_lead') ?: $about->t('excerpt') }}</p>
            @if (! $corpUi && $about->t('excerpt') && $profile?->t('about_lead'))
                <p class="jf-m-muted">{{ $about->t('excerpt') }}</p>
            @endif
            <x-m::button variant="soft" block :href="route('front.about')">{{ $moreLabel }}<x-m::icon name="next" size="16" /></x-m::button>
        </x-m::card>
    @endif

    @include('front.mobile.cms.partials-stats')

    @if ($categories->isNotEmpty())
        <x-m::section :title="__('front.cms.products')" :more="route('front.cms.products')" :more-label="$moreLabel">
            @if ($corpUi)
                <x-m::carousel :label="__('front.cms.products')">
                    @foreach ($categories as $category)
                        <a class="jf-m-cms-cat" href="{{ route('front.cms.products', ['category' => $category->slug]) }}">
                            <img class="jf-m-cms-backdrop" src="{{ \App\Support\OfficialPlaceholder::category($category->slug) }}" alt="" loading="lazy" decoding="async">
                            <strong>{{ $category->t('title') }}<x-m::icon name="next" size="16" /></strong>
                            <ul>
                                @foreach ($category->products->take(4) as $product)
                                    <li>{{ $product->t('title') }}</li>
                                @endforeach
                            </ul>
                        </a>
                    @endforeach
                </x-m::carousel>
            @else
                @foreach ($categories as $category)
                    @continue($category->products->isEmpty())
                    <div class="jf-m-stack">
                        <h3><a class="jf-m-cms-catlink" href="{{ route('front.cms.products', ['category' => $category->slug]) }}">{{ $category->t('title') }}<x-m::icon name="next" size="16" /></a></h3>
                        <x-m::carousel class="jf-m-carousel--half" :label="$category->t('title')">
                            @foreach ($category->products as $product)
                                @include('front.mobile.cms.partials-product', ['cardProduct' => $product, 'cardCategory' => $category, 'showMore' => true])
                            @endforeach
                        </x-m::carousel>
                    </div>
                @endforeach
            @endif
        </x-m::section>
    @endif

    @if ($sustainability)
        <section class="jf-m-cms-sustain{{ $corpUi ? ' jf-m-cms-sustain--photo' : '' }}">
            @if ($corpUi)
                <img class="jf-m-cms-backdrop" src="{{ \App\Support\OfficialPlaceholder::sustain() }}" alt="" loading="lazy" decoding="async">
            @endif
            <h2{!! \App\Support\FrontVisualEdit::attrs('sustainability.title', '可持续标题') !!}>{{ $sustainability->t('title') }}</h2>
            <p{!! \App\Support\FrontVisualEdit::attrs('sustainability.excerpt', '可持续摘要') !!}>{{ $sustainability->t('excerpt') }}</p>
            @if (! $corpUi && filled($sustainability->t('body')))
                <details class="jf-m-cms-inlinefold">
                    <summary>{{ __('front.cms.view_detail') }}</summary>
                    <x-m::rich-text :html="$sustainability->t('body')" />
                </details>
            @endif
            <x-m::button variant="primary" block :href="route('front.cms.page', ['slug' => 'sustainability'])">{{ $moreLabel }}</x-m::button>
        </section>
    @endif

    @if ($articles->isNotEmpty())
        <x-m::section :title="__('front.cms.news')" :more="route('front.cms.news')" :more-label="$moreLabel">
            @if ($corpUi)
                <a class="jf-m-cms-feature" href="{{ route('front.cms.news.show', ['slug' => $newsFeature->slug]) }}">
                    <img class="jf-m-cms-backdrop" src="{{ \App\Support\OfficialPlaceholder::articleCover($newsFeature->cover, $newsFeature->slug) }}" alt="" loading="lazy" decoding="async">
                    <time>{{ optional($newsFeature->published_at)->format('Y / m / d') }}</time>
                    <h3>{{ $newsFeature->t('title') }}</h3>
                </a>
                @if ($newsGold)
                    <a class="jf-m-cms-gold" href="{{ route('front.cms.news.show', ['slug' => $newsGold->slug]) }}">
                        <time>{{ optional($newsGold->published_at)->format('Y / m / d') }}</time>
                        <h3>{{ $newsGold->t('title') }}</h3>
                        <p class="jf-m-cms-clamp">{{ $newsGold->t('excerpt') }}</p>
                        <span>{{ __('front.cms.explore') }}<x-m::icon name="next" size="14" /></span>
                    </a>
                @endif
                @if ($newsRest->isNotEmpty())
                    <div class="jf-m-list">
                        @foreach ($newsRest as $article)
                            @include('front.mobile.cms.partials-news', ['newsArticle' => $article])
                        @endforeach
                    </div>
                @endif
            @else
                <div class="jf-m-list">
                    @foreach ($articles as $article)
                        @include('front.mobile.cms.partials-news', ['newsArticle' => $article])
                    @endforeach
                </div>
            @endif
        </x-m::section>
    @endif

    <x-m::section :title="__('front.cms.contact')" :lead="$corpUi ? ($page?->t('title') ?: $siteName) : null">
        @include('front.mobile.cms.partials-contact-info')
        <x-m::button variant="primary" block :href="route('front.cms.contact')">{{ $moreLabel }}<x-m::icon name="next" size="16" /></x-m::button>
    </x-m::section>
</x-m::page>

@if ($veOn)
    @include('jalen-filament-theme::visual-edit.shell', [
        'saveUrl' => route('front.visual.official-home'),
        'title' => '官网首页文案',
    ])
@endif
@endsection
