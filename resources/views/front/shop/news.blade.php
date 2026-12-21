@extends('front.layouts.app')

@php
    $title = __('front.shop.news');
    $description = __('front.shop.news');
@endphp

@section('content')
<section class="jf-container jf-mall-page">
    <div class="jf-mall-pagehead">
        <h1>{{ __('front.shop.news') }}</h1>
    </div>
    <ul class="jf-mall-news">
        @forelse ($articles as $article)
            <li>
                @if ($cover = \App\Support\ShopPlaceholder::article($article->slug))
                    <a href="{{ route('front.cms.news.show', ['slug' => $article->slug]) }}"><img src="{{ $cover }}" alt="" loading="lazy" decoding="async"></a>
                @endif
                <a href="{{ route('front.cms.news.show', ['slug' => $article->slug]) }}">{{ \App\Support\ShopCatalog::articleField($article->slug, 'title', $article->title) }}</a>
                @if ($article->excerpt)
                    <p>{{ \App\Support\ShopCatalog::articleField($article->slug, 'excerpt', $article->excerpt) }}</p>
                @endif
            </li>
        @empty
            <li>{{ __('front.shop.empty') }}</li>
        @endforelse
    </ul>
    <div class="jf-site-pager">{{ $articles->links() }}</div>
</section>
@endsection
