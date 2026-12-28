@extends('front.mobile.layouts.app')

@php
    $mobileBack = route('front.cms.news');
    $mobileTitle = __('front.cms.news');
@endphp

@section('content')
@if ($corpUi)
    @include('front.mobile.cms.partials-banner', [
        'bannerTitle' => __('front.cms.news'),
        'bannerHeading' => false,
        'bannerCrumbs' => [
            ['label' => __('front.cms.news'), 'url' => route('front.cms.news')],
            ['label' => $article->t('title')],
        ],
    ])
@endif

<x-m::page class="jf-m-cms">
    <x-m::card class="jf-m-cms-article">
        <p class="jf-m-kicker">{{ $article->t('category') ?: __('front.cms.news') }}</p>
        <h1>{{ $article->t('title') }}</h1>
        @if ($article->published_at)
            <p class="jf-m-muted"><time datetime="{{ $article->published_at->toDateString() }}">{{ $article->published_at->format($corpUi ? 'Y / m / d' : 'Y-m-d') }}</time></p>
        @endif
        <img class="jf-m-media" src="{{ $ogImage }}" alt="" fetchpriority="high" decoding="async">
        <x-m::rich-text :html="$article->t('body')" />
    </x-m::card>

    @if (($prev ?? null) || ($next ?? null))
        <nav class="jf-m-list" aria-label="{{ __('front.cms.news') }}">
            @if ($prev ?? null)
                <a class="jf-m-cms-adjacent" href="{{ route('front.cms.news.show', ['slug' => $prev->slug]) }}">
                    <small>{{ __('front.cms.prev_article') }}</small>
                    <span>{{ $prev->t('title') }}</span>
                </a>
            @endif
            @if ($next ?? null)
                <a class="jf-m-cms-adjacent" href="{{ route('front.cms.news.show', ['slug' => $next->slug]) }}">
                    <small>{{ __('front.cms.next_article') }}</small>
                    <span>{{ $next->t('title') }}</span>
                </a>
            @endif
        </nav>
    @endif
    <x-m::button block :href="route('front.cms.news')">{{ __('front.cms.back_news') }}</x-m::button>
</x-m::page>
@endsection
