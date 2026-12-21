@extends('front.layouts.app')

@php
    $title = __('front.cms.news');
    $description = __('front.cms.news_lead');
    $corpUi = \App\Support\FrontSkin::usesCorpUi();
@endphp

@section('content')
@include('front.cms.partials-banner', [
    'bannerTitle' => __('front.cms.news'),
    'bannerCrumbs' => [['label' => __('front.cms.news')]],
])
<section class="jf-container jf-site-section">
    @unless ($corpUi)
        <h1>{{ __('front.cms.news') }}</h1>
    @endunless
    <p class="jf-site-lead">{{ __('front.cms.news_lead') }}</p>
    @if (($categories ?? collect())->isNotEmpty())
        <nav class="jf-site-filters" aria-label="{{ __('front.cms.category') }}">
            <a class="jf-site-filter {{ ($category ?? '') === '' ? 'is-active' : '' }}" href="{{ route('front.cms.news') }}">{{ __('front.cms.all_categories') }}</a>
            @foreach ($categories as $item)
                <a class="jf-site-filter {{ ($category ?? '') === $item ? 'is-active' : '' }}" href="{{ route('front.cms.news', ['category' => $item]) }}">{{ $item }}</a>
            @endforeach
        </nav>
    @endif
    <div class="jf-site-list">
        @forelse ($articles as $article)
            <a class="jf-site-row" href="{{ route('front.cms.news.show', ['slug' => $article->slug]) }}">
                @if ($cover = \App\Support\OfficialPlaceholder::articleImage($article->cover, $article->slug))
                    <img src="{{ $cover }}" alt="" loading="lazy" decoding="async">
                @endif
                <div>
                    @if ($article->t('category'))
                        <p class="jf-site-kicker">{{ $article->t('category') }}</p>
                    @endif
                    <h2>{{ $article->t('title') }}</h2>
                    <p>{{ $article->t('excerpt') }}</p>
                </div>
                <time>{{ optional($article->published_at)->format($corpUi ? 'Y / m / d' : 'Y-m-d') }}</time>
            </a>
        @empty
            <p>{{ __('front.cms.empty') }}</p>
        @endforelse
    </div>
    <div class="jf-site-pager">{{ $articles->links() }}</div>
</section>
@endsection
