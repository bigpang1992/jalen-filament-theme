@extends('front.layouts.app')

@php
    $title = \App\Support\ShopCatalog::articleField($article->slug, 'title', $article->title);
    $description = \App\Support\ShopCatalog::articleField($article->slug, 'excerpt', $article->excerpt) ?: $title;
@endphp

@section('content')
<article class="jf-container jf-mall-page">
    <div class="jf-mall-pagehead">
        <h1>{{ $title }}</h1>
    </div>
    @if ($cover = \App\Support\ShopPlaceholder::article($article->slug))
        <img class="jf-mall-article-cover" src="{{ $cover }}" alt="" fetchpriority="high" decoding="async">
    @endif
    @if ($article->excerpt)
        <p class="jf-mall-muted">{{ \App\Support\ShopCatalog::articleField($article->slug, 'excerpt', $article->excerpt) }}</p>
    @endif
    <div class="jf-mall-body">{!! \App\Support\ShopCatalog::articleField($article->slug, 'body', $article->body) !!}</div>
</article>
@endsection
